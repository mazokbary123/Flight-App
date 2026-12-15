<?php

declare(strict_types=1);

namespace Tests\Unit\Api;

use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Utils\AuthBasic;
use App\Utils\Config;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use Tests\Unit\Auth\AuthTestCase;

// curl -u email:mot_de_passe : l'API marche sans cookie
class ApiSansCookieTest extends AuthTestCase
{
    /** @var Engine&MockObject */
    private $app;

    private Request $request;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createUser('alice@example.com', 'secret-123');
        $this->request = new Request();
        $this->request->method = 'POST';
        $this->request->url = '/api/v1/commandes';
        $this->request->ip = '10.0.0.1';
        $this->request->data = new Collection();
        $this->app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'halt'])
            ->getMock();
        $this->app->method('request')->willReturn($this->request);
        $this->app->method('response')->willReturn(new Response());
    }

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_AUTHORIZATION']);
        parent::tearDown();
    }

    private function identifiants(string $email, string $motDePasse): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic ' . base64_encode($email . ':' . $motDePasse);
    }

    private function authentification(): AuthMiddleware
    {
        return new AuthMiddleware($this->app, $this->auth, new Config(['app' => ['base_url' => '/']]));
    }

    public function testGoodPasswordConnectsWithoutCookie(): void
    {
        $this->identifiants('alice@example.com', 'secret-123');
        $this->app->expects($this->never())->method('halt');

        $this->authentification()->before([]);

        $this->assertSame('alice@example.com', $this->auth->user()?->email);
        $this->assertNull($this->cookie->get(), 'aucun cookie créé');
    }

    public function testWrongPasswordGives401AndIsLogged(): void
    {
        $this->identifiants('alice@example.com', 'mauvais');
        $this->app->expects($this->once())->method('halt')->with(401);

        $this->authentification()->before([]);

        $this->assertSame(1, (int) $this->db->fetchField("SELECT COUNT(*) FROM journal_action WHERE action = 'connexion_echouee'"));
    }

    public function testTooManyFailuresGive429(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->auth->connecterPourLaRequete('alice@example.com', 'mauvais', '10.0.0.1');
        }
        $this->identifiants('alice@example.com', 'secret-123');
        $this->app->expects($this->once())->method('halt')->with(429);

        $this->authentification()->before([]);
    }

    public function testCsrfTokenIsNotNeededWithThePasswordButStillForPages(): void
    {
        $this->identifiants('alice@example.com', 'secret-123');
        $this->app->expects($this->once())->method('halt')->with(403);

        (new CsrfMiddleware($this->app, $this->csrf))->before([]);   // API : pas de jeton demandé

        $this->request->url = '/account/profil';
        (new CsrfMiddleware($this->app, $this->csrf))->before([]);   // page : jeton toujours obligatoire
    }

    public function testReadsTheHeader(): void
    {
        $this->assertNull(AuthBasic::identifiants($this->request));
        $this->identifiants('alice@example.com', 'mot:de:passe');
        $this->assertSame(['alice@example.com', 'mot:de:passe'], AuthBasic::identifiants($this->request));
    }
}
