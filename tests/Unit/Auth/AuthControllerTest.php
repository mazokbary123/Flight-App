<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Controller\Auth\LoginController;
use App\Controller\Auth\PasswordResetController;
use App\Controller\Auth\RegisterController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Model\Auth\DemandeLien;
use App\Model\Auth\User;
use App\Utils\Config;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Contrôleurs + middlewares d'authentification, avec un Engine simulé
 * et une vraie base SQLite en mémoire.
 */
class AuthControllerTest extends AuthTestCase
{
    /** @var Request */
    private $request;

    /** @var Response */
    private $response;

    /** @var Engine&MockObject */
    private $app;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new Request();
        $this->request->method = 'POST';
        $this->request->ip = '10.0.0.1';
        $this->request->data = new Collection();
        $this->request->query = new Collection();
        $this->response = new Response();

        // render / redirect / request / response / halt sont des méthodes mappées (__call)
        $this->app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request', 'response', 'halt'])
            ->getMock();
        $this->app->method('request')->willReturn($this->request);
        $this->app->method('response')->willReturn($this->response);
    }

    /**
     * @param array<string, string> $data
     */
    private function post(array $data): void
    {
        $this->request->data = new Collection($data);
    }

    private function register(): RegisterController
    {
        return new RegisterController($this->app, $this->db, $this->auth, $this->flash, $this->liens);
    }

    private function login(): LoginController
    {
        return new LoginController($this->app, $this->auth, $this->flash);
    }

    private function passwordReset(): PasswordResetController
    {
        return new PasswordResetController($this->app, $this->db, $this->flash, $this->liens);
    }

    // ------------------------------------------------------------------
    // Inscription
    // ------------------------------------------------------------------

    public function testRegisterCreatesAccountAndLogsIn(): void
    {
        $this->post(['email' => 'New@Example.com', 'password' => 'secret-123', 'password_confirmation' => 'secret-123']);
        $this->app->expects($this->once())->method('redirect')->with('/');

        $this->register()->store();

        $this->assertTrue((new User($this->db))->findByEmail('new@example.com'));
        $this->assertTrue($this->auth->check());
    }

    public function testRegisterKeepsInputAndShowsOnlyTheRelevantError(): void
    {
        $this->post(['email' => 'bob@example.com', 'password' => 'secret-123', 'password_confirmation' => 'other-123']);
        $this->app->expects($this->never())->method('redirect');
        $this->app->expects($this->once())->method('render')->with(
            'auth/register',
            $this->callback(static function (array $data): bool {
                return $data['old']['email'] === 'bob@example.com'
                    && array_keys($data['errors']) === ['password_confirmation'];
            })
        );

        $this->register()->store();

        $this->assertSame(422, $this->response->status());
        $this->assertFalse((new User($this->db))->findByEmail('bob@example.com'));
    }

    public function testRegisterRejectsDuplicateEmail(): void
    {
        $this->createUser('dup@example.com');
        $this->post(['email' => 'DUP@example.com', 'password' => 'secret-123', 'password_confirmation' => 'secret-123']);
        $this->app->expects($this->once())->method('render')->with(
            'auth/register',
            $this->callback(static function (array $data): bool {
                return isset($data['errors']['email']);
            })
        );

        $this->register()->store();
    }

    // ------------------------------------------------------------------
    // Connexion
    // ------------------------------------------------------------------

    public function testLoginErrorIsGenericForWrongPasswordAndUnknownEmail(): void
    {
        $this->createUser();
        $this->app->expects($this->exactly(2))->method('render')->with(
            'auth/login',
            $this->callback(static function (array $data): bool {
                return $data['error'] === LoginController::INVALID_CREDENTIALS;
            })
        );

        $this->post(['email' => 'alice@example.com', 'password' => 'wrong-pass']);
        $this->login()->store();
        $this->post(['email' => 'ghost@example.com', 'password' => 'wrong-pass']);
        $this->login()->store();

        $this->assertSame(401, $this->response->status());
    }

    public function testLoginSuccessRedirectsToHome(): void
    {
        $this->createUser();
        $this->post(['email' => 'alice@example.com', 'password' => 'secret-123']);
        $this->app->expects($this->once())->method('redirect')->with('/');

        $this->login()->store();

        $this->assertTrue($this->auth->check());
    }

    public function testLogoutEndsSession(): void
    {
        $this->auth->login($this->createUser());
        $this->app->expects($this->once())->method('redirect')->with('/login');

        $this->login()->logout();

        $this->assertFalse($this->auth->check());
    }

    // ------------------------------------------------------------------
    // Mot de passe oublié
    // ------------------------------------------------------------------

    private function lienOublie(): string
    {
        $this->post(['email' => 'Alice@Example.com']);
        $this->passwordReset()->demander();

        return $this->dernierJeton();
    }

    private function choisir(string $jeton, string $motDePasse): int
    {
        $this->post(['jeton' => $jeton, 'password' => $motDePasse, 'password_confirmation' => $motDePasse]);
        $this->passwordReset()->reinitialiser();

        $status = $this->response->status();

        return is_int($status) ? $status : 0;
    }

    private function peutSeConnecter(string $motDePasse): bool
    {
        return (new User($this->db))->authenticate('alice@example.com', $motDePasse);
    }

    public function testForgotPasswordSendsALinkAndChangesNothingYet(): void
    {
        $this->createUser();

        $jeton = $this->lienOublie();

        $this->assertNotSame('', $jeton);
        $this->assertStringContainsString('À : alice@example.com', $this->emails());
        $this->assertTrue($this->peutSeConnecter('secret-123'), 'mot de passe inchangé');
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM jeton_compte WHERE jeton_hash = ?', [$jeton]), 'jeton haché en base');
    }

    public function testForgotPasswordSaysTheSameForAnUnknownAddress(): void
    {
        $this->createUser();
        $this->app->expects($this->exactly(2))->method('redirect')->with('/login');

        $this->lienOublie();
        $connue = $this->flash->lire();
        $envoyes = $this->emails();
        $this->post(['email' => 'ghost@example.com']);
        $this->passwordReset()->demander();

        $this->assertSame($connue, $this->flash->lire());
        $this->assertSame($envoyes, $this->emails(), 'aucun e-mail pour une adresse inconnue');
    }

    public function testForgotPasswordIsLimitedForKnownAndUnknownAddresses(): void
    {
        $this->createUser();
        foreach (['alice@example.com', 'ghost@example.com'] as $email) {
            $this->response->status(200);
            $this->post(['email' => $email]);
            for ($i = 0; $i < DemandeLien::MAX_PAR_EMAIL; $i++) {
                $this->passwordReset()->demander();
            }
            $this->assertSame(200, $this->response->status());

            $this->passwordReset()->demander();
            $this->assertSame(429, $this->response->status(), $email);
        }
        $this->assertSame(DemandeLien::MAX_PAR_EMAIL, substr_count($this->emails(), '?jeton='));
    }

    public function testResetLinkWorksOnlyOnce(): void
    {
        $this->createUser();
        $jeton = $this->lienOublie();

        $this->choisir($jeton, 'brand-new-1');
        $this->assertTrue($this->peutSeConnecter('brand-new-1'));
        $this->assertFalse($this->peutSeConnecter('secret-123'));

        $this->assertSame(410, $this->choisir($jeton, 'brand-new-2'));
        $this->assertTrue($this->peutSeConnecter('brand-new-1'));
    }

    public function testExpiredReplacedOrInventedLinkIsRefused(): void
    {
        $this->createUser();
        $premier = $this->lienOublie();
        $second = $this->lienOublie();

        $this->assertSame(410, $this->choisir($premier, 'brand-new-1'), 'remplacé par le second');
        $this->assertSame(410, $this->choisir('', 'brand-new-1'), 'vide');
        $this->assertSame(410, $this->choisir('abc', 'brand-new-1'), 'inventé');

        $this->db->runQuery("UPDATE jeton_compte SET expire_le = datetime('now', '-1 second')");
        $this->assertSame(410, $this->choisir($second, 'brand-new-1'), 'expiré');
        $this->assertTrue($this->peutSeConnecter('secret-123'));
    }

    public function testEmailLinkCannotChangeThePassword(): void
    {
        $alice = $this->createUser();
        $this->liens->verification($alice, $alice->email);

        $this->assertSame(410, $this->choisir($this->dernierJeton(), 'brand-new-1'));
    }

    public function testBadNewPasswordKeepsTheLinkUsable(): void
    {
        $this->createUser();
        $jeton = $this->lienOublie();

        $this->assertSame(422, $this->choisir($jeton, 'short'));
        $this->choisir($jeton, 'brand-new-1');
        $this->assertTrue($this->peutSeConnecter('brand-new-1'));
    }

    // ------------------------------------------------------------------
    // Middlewares
    // ------------------------------------------------------------------

    public function testAuthMiddlewareRedirectsGuests(): void
    {
        $this->app->expects($this->once())->method('halt')->with(303);
        $middleware = new AuthMiddleware($this->app, $this->auth, new Config(['app' => ['base_url' => '/']]));

        $middleware->before([]);

        $this->assertSame('/login', $this->response->headers()['Location']);
    }

    public function testCsrfMiddlewareRejectsMissingToken(): void
    {
        $this->post(['email' => 'x@example.com']);
        $this->app->expects($this->once())->method('halt')->with(403);

        (new CsrfMiddleware($this->app, $this->csrf))->before([]);
    }

    public function testCsrfMiddlewareAcceptsValidToken(): void
    {
        $this->post(['_csrf' => $this->csrf->token()]);
        $this->app->expects($this->never())->method('halt');

        (new CsrfMiddleware($this->app, $this->csrf))->before([]);
    }
}
