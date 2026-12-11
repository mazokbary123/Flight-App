<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Controller\Auth\RegisterController;
use App\Controller\Auth\VerificationEmailController;
use App\Middleware\EmailVerifieMiddleware;
use App\Model\Auth\DemandeLien;
use App\Model\Auth\User;
use App\Utils\Config;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;

/** Vérification de l'adresse e-mail. */
class VerificationEmailTest extends AuthTestCase
{
    private Request $request;
    private Response $response;

    /** @var Engine&MockObject */
    private $app;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new Request();
        $this->request->ip = '10.0.0.1';
        $this->request->data = new Collection();
        $this->request->query = new Collection();
        $this->response = new Response();

        $this->app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request', 'response', 'halt'])
            ->getMock();
        $this->app->method('request')->willReturn($this->request);
        $this->app->method('response')->willReturn($this->response);
    }

    private function ouvrir(string $jeton): string
    {
        $this->request->query = new Collection(['jeton' => $jeton]);
        $this->controleur()->verifier();

        return $this->flash->lire()[0]['type'];
    }

    private function controleur(): VerificationEmailController
    {
        return new VerificationEmailController($this->app, $this->db, $this->auth, $this->flash, $this->liens);
    }

    private function compte(int $id): User
    {
        $user = new User($this->db);
        $user->findById($id);

        return $user;
    }

    public function testRegisterSendsALinkThatVerifiesTheAddressOnce(): void
    {
        $this->request->data = new Collection(['email' => 'bob@example.com', 'password' => 'secret-123', 'password_confirmation' => 'secret-123']);
        (new RegisterController($this->app, $this->db, $this->auth, $this->flash, $this->liens))->store();
        $this->flash->lire();
        $bob = new User($this->db);
        $bob->findByEmail('bob@example.com');
        $this->assertFalse($bob->emailVerifie());

        $jeton = $this->dernierJeton();
        $this->assertSame('succes', $this->ouvrir($jeton));
        $this->assertTrue($this->compte($bob->id)->emailVerifie());
        $this->assertSame('erreur', $this->ouvrir($jeton), 'une seule fois');
    }

    public function testExpiredLinkIsRefused(): void
    {
        $alice = $this->createUser();
        $this->liens->verification($alice, $alice->email);
        $this->db->runQuery("UPDATE jeton_compte SET expire_le = datetime('now', '-1 second')");

        $this->assertSame('erreur', $this->ouvrir($this->dernierJeton()));
        $this->assertFalse($this->compte($alice->id)->emailVerifie());
    }

    public function testNewAddressReplacesTheOldOneOnlyAfterConfirmation(): void
    {
        $alice = $this->createUser();
        $alice->demanderNouvelEmail('alice2@example.com');
        $this->liens->verification($alice, 'alice2@example.com');
        $this->assertSame('alice@example.com', $this->compte($alice->id)->email);

        $this->assertSame('succes', $this->ouvrir($this->dernierJeton()));

        $this->assertSame('alice2@example.com', $this->compte($alice->id)->email);
        $this->assertNull($this->compte($alice->id)->email_en_attente);
        $this->assertSame(
            'alice@example.com → alice2@example.com',
            $this->db->fetchField("SELECT detail FROM journal_action WHERE action = 'email_change'")
        );
    }

    public function testAddressTakenMeanwhileIsRefused(): void
    {
        $alice = $this->createUser();
        $alice->demanderNouvelEmail('prise@example.com');
        $this->liens->verification($alice, 'prise@example.com');
        $this->createUser('prise@example.com');

        $this->assertSame('erreur', $this->ouvrir($this->dernierJeton()));
        $this->assertSame('alice@example.com', $this->compte($alice->id)->email);
    }

    public function testResendIsLimited(): void
    {
        $this->auth->login($this->createUser());
        $types = [];
        for ($i = 0; $i <= DemandeLien::MAX_PAR_EMAIL; $i++) {
            $this->controleur()->renvoyer();
            $types[] = $this->flash->lire()[0]['type'];
        }

        $this->assertSame(['succes', 'succes', 'succes', 'erreur'], $types);
    }

    public function testOrderNeedsAVerifiedAddress(): void
    {
        $alice = $this->createUser();
        $this->auth->login($alice);
        $middleware = new EmailVerifieMiddleware($this->app, $this->auth, new Config(['app' => ['base_url' => '/']]), $this->flash);
        $this->app->expects($this->once())->method('halt')->with(303);

        $middleware->before([]);
        $this->assertSame('/account', $this->response->headers()['Location']);

        $alice->confirmerEmail($alice->email);
        $middleware->before([]); // vérifié : ne s'arrête plus (halt appelé une seule fois)
    }
}
