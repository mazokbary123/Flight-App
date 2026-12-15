<?php

declare(strict_types=1);

namespace Tests\Unit\Api;

use App\Controller\Api\Reponse;
use App\Controller\Api\V1\CommandeControllerV1;
use App\Model\Auth\User;
use App\Model\Boutique\Commande;
use App\Model\Boutique\PanierLigne;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use Tests\Unit\Auth\AuthTestCase;

/** TP webservices, partie 2 : GET /api/v1/commandes et /api/v1/commandes/@id */
class CommandeApiV1Test extends AuthTestCase
{
    /** @var Engine&MockObject */
    private $app;

    private array $json = [];

    protected function setUp(): void
    {
        parent::setUp();
        $request = new Request();
        $request->query = new Collection();
        $this->app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json', 'request', 'response'])
            ->getMock();
        $this->app->method('request')->willReturn($request);
        $this->app->method('response')->willReturn(new Response());
        $this->app->method('json')->willReturnCallback(function ($donnees, int $code = 200): void {
            $this->json = [$code, $donnees];
        });
    }

    private function api(): CommandeControllerV1
    {
        return new CommandeControllerV1($this->app, $this->db, $this->auth, new Reponse($this->app));
    }

    private function commandeDe(User $client): int
    {
        (new PanierLigne($this->db))->definirQuantite($client->id, 1, 2);

        return (new Commande($this->db))->passerCommande($client->id, 'Lot II A 12, Antananarivo')->id;
    }

    private function connecter(string $email): void
    {
        $user = new User($this->db);
        if (!$user->findByEmail($email)) {
            $user = $this->createUser($email);
        }
        $this->auth->login($user);
    }

    public function testClientGetsAPlainListOfHisOwnOrders(): void
    {
        $alice = $this->createUser('alice@example.com');
        $premiere = $this->commandeDe($alice);
        $seconde = $this->commandeDe($alice);
        $this->commandeDe($this->createUser('bob@example.com'));
        $this->connecter('alice@example.com');

        $this->api()->lister();

        [$code, $liste] = $this->json;
        $this->assertSame(200, $code);
        $this->assertTrue(array_is_list($liste), 'une liste JSON [ ... ], sans enveloppe');
        $this->assertSame([$premiere, $seconde], array_column($liste, 'id'), 'les siennes, de la plus ancienne à la plus récente');
        $this->assertSame('en_attente', $liste[0]['statut']);
        $this->assertSame(50000, $liste[0]['total'], 'un nombre, pas un texte');
        $this->assertSame('alice@example.com', $liste[0]['client_email']);
    }

    public function testAdminSeesAllOrders(): void
    {
        $this->commandeDe($this->createUser('alice@example.com'));
        $this->commandeDe($this->createUser('bob@example.com'));
        $this->connecter('admin@gmail.com');

        $this->api()->lister();

        $this->assertCount(2, $this->json[1]);
    }

    public function testNoOrderGivesAnEmptyList(): void
    {
        $this->connecter('alice@example.com');

        $this->api()->lister();

        $this->assertSame([200, []], $this->json);
        $this->assertSame('[]', json_encode($this->json[1]), 'JSON valide');
    }

    public function testOneOrderOr404(): void
    {
        $id = $this->commandeDe($this->createUser('alice@example.com'));

        $this->connecter('alice@example.com');
        $this->api()->lire((string) $id);
        $this->assertSame(200, $this->json[0]);
        $this->assertSame($id, $this->json[1]['id']);

        $this->api()->lire('99999');
        $this->assertSame([404, ['erreur' => 'Commande introuvable']], $this->json);

        $this->connecter('bob@example.com');
        $this->api()->lire((string) $id);
        $this->assertSame(404, $this->json[0], 'la commande d\'un autre client reste cachée');
    }

    public function testOnlyApiAddressesAnswerInJson(): void
    {
        $this->assertTrue(Reponse::estApi('/api'));
        $this->assertTrue(Reponse::estApi('/api/v1/inconnu'));
        $this->assertFalse(Reponse::estApi('/apiculture'));
        $this->assertFalse(Reponse::estApi('/commandes'));
    }
}
