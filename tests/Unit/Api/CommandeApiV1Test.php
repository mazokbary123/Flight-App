<?php

declare(strict_types=1);

namespace Tests\Unit\Api;

use App\Controller\Api\Reponse;
use App\Controller\Api\V1\CommandeControllerV1;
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

/** TP webservices, partie 2 : GET /api/v1/commandes et /api/v1/commandes/@id */
class CommandeApiV1Test extends AuthTestCase
{
    /** @var Engine&MockObject */
    private $app;

    private array $json = [];

    private Request $request;
    private Response $response;

    protected function setUp(): void
    {
        parent::setUp();
        $this->request = $request = new Request();
        $this->response = new Response();
        $request->query = new Collection();
        $this->app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json', 'request', 'response'])
            ->getMock();
        $this->app->method('request')->willReturn($request);
        $this->app->method('response')->willReturn($this->response);
        $this->app->method('json')->willReturnCallback(function ($donnees, int $code = 200): void {
            $this->json = [$code, $donnees];
        });
    }

    private function api(): CommandeControllerV1
    {
        $notification = new NotificationCommande($this->db, $this->emailSimule);

        return new CommandeControllerV1($this->app, $this->db, $this->auth, new Reponse($this->app), $notification);
    }

    private function commandeDe(User $client): int
    {
        (new PanierLigne($this->db))->definirQuantite($client->id, 1, 2);

        return (new Commande($this->db))->passerCommande($client->id, 'Lot II A 12, Antananarivo')->id;
    }

    private function corps(array $donnees): void
    {
        $this->request->body = (string) json_encode($donnees);
    }

    private function colonne(string $sql, int $id): mixed
    {
        return $this->db->fetchField($sql, [$id]);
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

    // Partie 10 : ce test échoue si un champ de la v1 est ajouté, retiré ou renommé
    public function testV1FieldsNeverChange(): void
    {
        $id = $this->commandeDe($this->createUser('alice@example.com'));
        $this->connecter('alice@example.com');

        $this->api()->lire((string) $id);

        $this->assertSame(['id', 'user_id', 'statut', 'adresse', 'total', 'cree_le', 'client_email'], array_keys($this->json[1]));
        $this->assertIsInt($this->json[1]['total']);
    }

    public function testVersionIsReadFromTheAddress(): void
    {
        $this->assertSame('1', Reponse::version('/api/v1/commandes'));
        $this->assertSame('2', Reponse::version('/api/v2'));
        $this->assertNull(Reponse::version('/api/commandes'));
        $this->assertNull(Reponse::version('/commandes'));
    }

    public function testOnlyApiAddressesAnswerInJson(): void
    {
        $this->assertTrue(Reponse::estApi('/api'));
        $this->assertTrue(Reponse::estApi('/api/v1/inconnu'));
        $this->assertFalse(Reponse::estApi('/apiculture'));
        $this->assertFalse(Reponse::estApi('/commandes'));
    }

    // ===================== Partie 5 : validation =====================

    public function testValidationErrorIsOneMessage(): void
    {
        $this->connecter('alice@example.com');

        $this->corps(['adresse' => '', 'lignes' => []]);
        $this->api()->creer();
        $this->assertSame([400, ['erreur' => 'adresse : Indiquez une adresse de livraison complète (au moins 10 caractères).']], $this->json);

        $this->corps(['adresse' => 'Lot II A 12, Antananarivo', 'lignes' => [['produit_id' => 1, 'quantite' => 1], ['produit_id' => 1, 'quantite' => 2]]]);
        $this->api()->creer();
        $this->assertSame([400, ['erreur' => 'lignes : ligne 2 : produit en double']], $this->json);
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM commande'));
    }

    public function testTheSameRulesForTheSiteAndTheApi(): void
    {
        $modele = new Commande($this->db);
        $this->db->runQuery("UPDATE produit SET supprime_le = datetime('now') WHERE id = 2");
        $bonne = ['adresse' => 'Lot II A 12, Antananarivo', 'lignes' => [['produit_id' => 1, 'quantite' => 2]]];

        $this->assertSame([], $modele->valider($bonne));
        $this->assertArrayHasKey('adresse', $modele->valider(['adresse' => 'Tana'] + $bonne));
        $this->assertSame('ligne 1 : quantite doit être au moins 1', $modele->valider(['lignes' => [['produit_id' => 1, 'quantite' => 0]]] + $bonne)['lignes']);
        $this->assertSame('ligne 1 : le produit 2 n\'est pas en vente', $modele->valider(['lignes' => [['produit_id' => 2, 'quantite' => 1]]] + $bonne)['lignes']);
        $this->assertSame('ligne 1 : produit_id et quantite (nombres entiers) attendus', $modele->valider(['lignes' => [['produit_id' => '1', 'quantite' => 1]]] + $bonne)['lignes']);
        $this->assertSame([], Commande::validerStatut('livree'));
        $this->assertArrayHasKey('statut', Commande::validerStatut('payee'));
    }

    // ===================== Partie 4 : POST, PUT, DELETE =====================

    public function testCreateComputesTheTotalAndGives201WithLocation(): void
    {
        $this->connecter('alice@example.com');
        $prix = (int) $this->colonne('SELECT prix FROM produit WHERE id = ?', 1);
        $stock = (int) $this->colonne('SELECT stock FROM produit WHERE id = ?', 1);
        $this->corps(['adresse' => 'Lot II A 12, Antananarivo', 'lignes' => [['produit_id' => 1, 'quantite' => 3]], 'total' => 1]);

        $this->api()->creer();

        [$code, $commande] = $this->json;
        $this->assertSame(201, $code);
        $this->assertSame('/api/v1/commandes/' . $commande['id'], $this->response->getHeader('Location'));
        $this->assertSame(3 * $prix, $commande['total'], 'le total envoyé par le client est ignoré');
        $this->assertSame('en_attente', $commande['statut']);
        $this->assertSame($stock - 3, (int) $this->colonne('SELECT stock FROM produit WHERE id = ?', 1));
    }

    public function testCreateRefusesBadDataOrMissingStock(): void
    {
        $this->connecter('alice@example.com');
        $this->request->body = 'pas du JSON';
        $this->api()->creer();
        $this->assertSame([400, ['erreur' => 'Corps JSON invalide']], $this->json);

        $this->corps(['adresse' => 'Lot II A 12, Antananarivo', 'lignes' => [['produit_id' => 1, 'quantite' => 0]]]);
        $this->api()->creer();
        $this->assertSame(400, $this->json[0]);

        $this->corps(['adresse' => 'Lot II A 12, Antananarivo', 'lignes' => [['produit_id' => 1, 'quantite' => 9999]]]);
        $this->api()->creer();
        $this->assertSame(409, $this->json[0]);
        $this->assertStringContainsString('Stock insuffisant', $this->json[1]['erreur']);
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM commande'), 'rien d\'enregistré');
    }

    public function testAdminChangesTheStatusWithTheSameRulesAsTheSite(): void
    {
        $id = $this->commandeDe($this->createUser('alice@example.com'));
        $this->connecter('admin@gmail.com');

        $this->corps(['statut' => 'expediee']);
        $this->api()->modifier((string) $id);
        $this->assertSame(200, $this->json[0]);
        $this->assertSame('expediee', $this->json[1]['statut']);
        $this->assertSame(2, (int) $this->colonne('SELECT COUNT(*) FROM commande_historique WHERE commande_id = ?', $id), 'historique noté');
        $this->assertStringContainsString('À : alice@example.com', $this->emails(), 'client prévenu');

        $this->corps(['statut' => 'en_attente']);
        $this->api()->modifier((string) $id);
        $this->assertSame(409, $this->json[0], 'pas de retour en arrière');

        $this->corps(['statut' => 'payee']);
        $this->api()->modifier((string) $id);
        $this->assertSame(400, $this->json[0], 'statut inconnu');

        $this->api()->modifier('99999');
        $this->assertSame(404, $this->json[0]);
    }

    public function testClientCanOnlyCancelAndGestionnaireCannotChangeAnything(): void
    {
        $id = $this->commandeDe($this->createUser('alice@example.com'));
        $this->connecter('alice@example.com');
        $this->corps(['statut' => 'livree']);
        $this->api()->modifier((string) $id);
        $this->assertSame(403, $this->json[0]);

        $this->createUser('gestionnaire@example.com')->changerRole('gestionnaire');
        $this->connecter('gestionnaire@example.com');
        $this->corps(['statut' => 'expediee']);
        $this->api()->modifier((string) $id);
        $this->assertSame(403, $this->json[0]);
        $this->api()->supprimer((string) $id);
        $this->assertSame(403, $this->json[0]);
        $this->assertSame('en_attente', $this->colonne('SELECT statut FROM commande WHERE id = ?', $id));
    }

    public function testDeleteCancelsTheOrderWith204AndNoBody(): void
    {
        $id = $this->commandeDe($this->createUser('alice@example.com'));
        $stock = (int) $this->colonne('SELECT stock FROM produit WHERE id = ?', 1);
        $this->connecter('alice@example.com');
        $this->json = [];

        $this->api()->supprimer((string) $id);

        $this->assertSame(204, $this->response->status());
        $this->assertSame([], $this->json, 'pas de corps');
        $this->assertSame('', $this->response->getBody());
        $this->assertSame('annulee', $this->colonne('SELECT statut FROM commande WHERE id = ?', $id), 'gardée, mais annulée');
        $this->assertSame($stock + 2, (int) $this->colonne('SELECT stock FROM produit WHERE id = ?', 1), 'produits remis en stock');

        $this->api()->supprimer((string) $id);
        $this->assertSame(409, $this->json[0], 'déjà annulée');
        $this->api()->supprimer('99999');
        $this->assertSame(404, $this->json[0]);
    }
}
