<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Controller\Auth\LoginController;
use App\Controller\Auth\PasswordResetController;
use App\Controller\Auth\RegisterController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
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
        return new RegisterController($this->app, $this->db, $this->auth, $this->flash);
    }

    private function login(): LoginController
    {
        return new LoginController($this->app, $this->auth, $this->flash);
    }

    private function passwordReset(): PasswordResetController
    {
        return new PasswordResetController($this->app, $this->db, $this->flash);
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

    public function testForgotPasswordChangesPasswordDirectly(): void
    {
        $this->createUser();
        $this->post(['email' => 'Alice@Example.com', 'password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1']);
        $this->app->expects($this->once())->method('redirect')->with('/login');

        $this->passwordReset()->reset();

        $this->assertTrue((new User($this->db))->authenticate('alice@example.com', 'brand-new-1'));
        $this->assertFalse((new User($this->db))->authenticate('alice@example.com', 'secret-123'));
    }

    public function testForgotPasswordRejectsUnknownEmail(): void
    {
        $this->post(['email' => 'ghost@example.com', 'password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1']);
        $this->app->expects($this->never())->method('redirect');
        $this->app->expects($this->once())->method('render')->with(
            'auth/forgot_password',
            $this->callback(static function (array $data): bool {
                return $data['errors'] === ['email' => PasswordResetController::UNKNOWN_EMAIL]
                    && $data['old']['email'] === 'ghost@example.com';
            })
        );

        $this->passwordReset()->reset();

        $this->assertSame(422, $this->response->status());
    }

    public function testForgotPasswordValidatesNewPassword(): void
    {
        $this->createUser();
        $this->post(['email' => 'alice@example.com', 'password' => 'short', 'password_confirmation' => 'short']);
        $this->app->expects($this->once())->method('render')->with(
            'auth/forgot_password',
            $this->callback(static function (array $data): bool {
                return isset($data['errors']['password']);
            })
        );

        $this->passwordReset()->reset();

        $this->assertTrue((new User($this->db))->authenticate('alice@example.com', 'secret-123'), 'Mot de passe inchangé');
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
