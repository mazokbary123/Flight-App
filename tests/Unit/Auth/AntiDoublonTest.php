<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Middleware\AntiDoublonMiddleware;
use App\Model\Auth\EnvoiFormulaire;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;

/** Perte de connexion : un formulaire renvoyé avec la même clé n'est pas enregistré deux fois. */
class AntiDoublonTest extends AuthTestCase
{
    private const CLE = '0123456789abcdef0123456789abcdef';

    private Request $request;
    private Response $response;

    /** @var Engine&MockObject */
    private $app;

    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new Request();
        $this->request->method = 'POST';
        $this->request->data = new Collection(['_envoi' => self::CLE]);
        $this->response = new Response();
        $this->app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'halt'])
            ->getMock();
        $this->app->method('request')->willReturn($this->request);
        $this->app->method('response')->willReturn($this->response);
        $this->auth->login($this->createUser('alice@example.com'));
    }

    private function middleware(): AntiDoublonMiddleware
    {
        return new AntiDoublonMiddleware($this->app, $this->db, $this->auth, $this->flash);
    }

    private function reponse(int $statut, ?string $adresse): void
    {
        $this->response->status($statut);
        if ($adresse !== null) {
            $this->response->header('Location', $adresse);
        }
        $this->middleware()->after([]);
    }

    private function envois(): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM envoi_formulaire');
    }

    public function testSecondSendingOfTheSameFormIsNotProcessed(): void
    {
        $this->app->expects($this->once())->method('halt')->with(303);

        $this->middleware()->before([]); // 1er envoi : rien à bloquer
        $this->reponse(303, '/commandes/7');
        $this->middleware()->before([]); // nouvel essai

        $this->assertSame('/commandes/7', $this->response->getHeader('Location'));
        $this->assertStringContainsString('déjà arrivé', $this->flash->lire()[0]['texte']);
    }

    public function testRefusedFormCanBeSentAgain(): void
    {
        $this->app->expects($this->never())->method('halt');

        $this->reponse(422, null);
        $this->middleware()->before([]);

        $this->assertSame(0, $this->envois());
    }

    public function testKeyOfAnotherUserIsIgnored(): void
    {
        $this->reponse(303, '/commandes/7');
        $this->auth->login($this->createUser('bob@example.com'));

        $this->app->expects($this->never())->method('halt');
        $this->middleware()->before([]);
    }

    public function testFormWithoutAValidKeyWorksAsBefore(): void
    {
        $this->app->expects($this->never())->method('halt');
        foreach ([[], ['_envoi' => 'abc'], ['_envoi' => ['x']]] as $donnees) {
            $this->request->data = new Collection($donnees);
            $this->middleware()->before([]);
            $this->reponse(303, '/panier');
        }

        $this->assertSame(0, $this->envois());
    }

    public function testOldKeysAreForgotten(): void
    {
        $this->reponse(303, '/panier');
        $this->db->runQuery("UPDATE envoi_formulaire SET cree_le = datetime('now', '-2 days')");
        (new EnvoiFormulaire($this->db))->enregistrer(1, str_repeat('b', 32), '/panier');

        $this->assertSame(1, $this->envois());
    }
}
