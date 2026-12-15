<?php

declare(strict_types=1);

namespace Tests\Unit\Api;

use App\Controller\Api\Reponse;
use App\Controller\Api\V2\CommandeControllerV2;
use App\Model\Auth\User;
use App\Model\Boutique\Commande;
use App\Model\Boutique\PanierLigne;
use App\Utils\NotificationCommande;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use Tests\Unit\Auth\AuthTestCase;

// TP webservices, partie 7 : les six changements de la v2
class CommandeApiV2Test extends AuthTestCase
{
    /** @var Engine&MockObject */
    private $app;

    private array $json = [];
    private Request $request;
    private Response $response;

    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new Request();
        $this->request->query = new Collection();
        $this->response = new Response();
        $this->app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json', 'request', 'response'])
            ->getMock();
        $this->app->method('request')->willReturn($this->request);
        $this->app->method('response')->willReturn($this->response);
        $this->app->method('json')->willReturnCallback(function ($donnees, int $code = 200): void {
            $this->json = [$code, $donnees];
        });
    }

    private function api(): CommandeControllerV2
    {
        $notification = new NotificationCommande($this->db, $this->emailSimule);

        return new CommandeControllerV2($this->app, $this->db, $this->auth, new Reponse($this->app), $notification);
    }

    private function commandeDe(User $client): int
    {
        (new PanierLigne($this->db))->definirQuantite($client->id, 1, 1);

        return (new Commande($this->db))->passerCommande($client->id, 'Lot II A 12, Antananarivo')->id;
    }

    private function connecter(string $email): User
    {
        $user = new User($this->db);
        if (!$user->findByEmail($email)) {
            $user = $this->createUser($email);
        }
        $this->auth->login($user);

        return $user;
    }

    public function testListHasDataMetaAndTheNewFieldNames(): void
    {
        $alice = $this->createUser('alice@example.com');
        $id = $this->commandeDe($alice);
        $this->connecter('alice@example.com');

        $this->api()->lister();

        [$code, $reponse] = $this->json;
        $this->assertSame(200, $code);
        $this->assertSame(['data', 'meta'], array_keys($reponse));
        $this->assertSame(['page' => 1, 'limite' => 10, 'total' => 1], $reponse['meta']);
        $commande = $reponse['data'][0];
        $this->assertSame(['id', 'client', 'montant', 'statut', 'adresse', 'date_commande'], array_keys($commande));
        $this->assertSame($id, $commande['id']);
        $prix = (int) $this->db->fetchField('SELECT prix FROM produit WHERE id = 1');
        $this->assertSame(['valeur' => $prix, 'devise' => 'MGA'], $commande['montant']);
        $this->assertSame('alice@example.com', $commande['client']);
    }

    public function testPaginationAndStatusFilter(): void
    {
        $alice = $this->createUser('alice@example.com');
        $ids = [];
        for ($i = 0; $i < 5; $i++) {
            $ids[] = $this->commandeDe($alice);
        }
        $this->db->runQuery("UPDATE commande SET statut = 'livree' WHERE id IN (?, ?)", [$ids[0], $ids[3]]);
        $this->connecter('admin@gmail.com');

        $this->request->query = new Collection(['page' => '2', 'limite' => '2']);
        $this->api()->lister();
        $this->assertSame(['page' => 2, 'limite' => 2, 'total' => 5], $this->json[1]['meta']);
        $this->assertSame([$ids[2], $ids[3]], array_column($this->json[1]['data'], 'id'));

        $this->request->query = new Collection(['statut' => 'livree']);
        $this->api()->lister();
        $this->assertSame(2, $this->json[1]['meta']['total']);
        $this->assertSame([$ids[0], $ids[3]], array_column($this->json[1]['data'], 'id'));

        $this->request->query = new Collection(['limite' => '5000', 'page' => '-3']);
        $this->api()->lister();
        $this->assertSame(['page' => 1, 'limite' => 100, 'total' => 5], $this->json[1]['meta'], 'valeurs ramenées dans les bornes');

        $this->request->query = new Collection(['statut' => 'payee']);
        $this->api()->lister();
        $this->assertSame(400, $this->json[0]);
        $this->assertSame('VALIDATION', $this->json[1]['erreur']['code']);
        $this->assertArrayHasKey('statut', $this->json[1]['erreur']['champs']);
    }

    public function testOneOrderIsInDataAndErrorsAreDetailed(): void
    {
        $id = $this->commandeDe($this->createUser('alice@example.com'));
        $this->connecter('alice@example.com');

        $this->api()->lire((string) $id);
        $this->assertSame($id, $this->json[1]['data']['id']);

        $this->api()->lire('99999');
        $this->assertSame([404, ['erreur' => ['code' => 'INTROUVABLE', 'message' => 'Commande introuvable']]], $this->json);
    }

    public function testCreateGivesAllFieldErrorsAtOnce(): void
    {
        $this->connecter('alice@example.com');

        $this->request->body = (string) json_encode(['adresse' => 'Tana', 'lignes' => []]);
        $this->api()->creer();

        [$code, $reponse] = $this->json;
        $this->assertSame(400, $code);
        $this->assertSame('VALIDATION', $reponse['erreur']['code']);
        $this->assertSame(['adresse', 'lignes'], array_keys($reponse['erreur']['champs']), 'toutes les erreurs, pas seulement la première');

        $this->request->body = (string) json_encode(['adresse' => 'Lot II A 12, Antananarivo', 'lignes' => [['produit_id' => 1, 'quantite' => 1]]]);
        $this->api()->creer();
        $this->assertSame(201, $this->json[0]);
        $this->assertSame('/api/v2/commandes/' . $this->json[1]['data']['id'], $this->response->getHeader('Location'));
    }

    public function testMiddlewareErrorsFollowTheVersionFormat(): void
    {
        $this->assertSame('{"erreur":"Connexion requise."}', Reponse::corpsErreur('/api/v1/commandes', 'NON_CONNECTE', 'Connexion requise.'));
        $this->assertSame(
            '{"erreur":{"code":"NON_CONNECTE","message":"Connexion requise."}}',
            Reponse::corpsErreur('/api/v2/commandes', 'NON_CONNECTE', 'Connexion requise.')
        );
    }
}
