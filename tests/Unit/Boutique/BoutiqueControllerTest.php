<?php

declare(strict_types=1);

namespace Tests\Unit\Boutique;

use App\Controller\Auth\UtilisateurController;
use App\Controller\Boutique\CommandeController;
use App\Controller\Boutique\JournalController;
use App\Controller\Boutique\ProduitController;
use App\Controller\Boutique\TableauBordController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ClientMiddleware;
use App\Model\Auth\User;
use App\Model\Boutique\Commande;
use App\Model\Boutique\CommandeException;
use App\Model\Boutique\JournalAction;
use App\Model\Boutique\PanierLigne;
use App\Model\Boutique\Produit;
use App\Utils\Config;
use App\Utils\NotificationCommande;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use Tests\Unit\Auth\AuthTestCase;

/**
 * Contrôleurs et middlewares de la boutique : droits, propriété des données, formulaires, double envoi.
 */
class BoutiqueControllerTest extends AuthTestCase
{
    private Request $request;
    private Response $response;

    /** @var Engine&MockObject */
    private $app;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new Request();
        $this->request->method = 'POST';
        $this->request->url = '/';
        $this->request->data = new Collection();
        $this->request->query = new Collection();
        $this->response = new Response();

        $this->app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request', 'response', 'halt', 'json'])
            ->getMock();
        $this->app->method('request')->willReturn($this->request);
        $this->app->method('response')->willReturn($this->response);
    }

    private function post(array $data): void
    {
        $this->request->data = new Collection($data);
    }

    private function connecter(string $email): User
    {
        $user = new User($this->db);
        if (!$user->findByEmail($email)) {
            $this->createUser($email);
            $user->findByEmail($email);
        }
        $this->auth->login($user);

        return $user;
    }

    private function commandeDe(User $user): int
    {
        (new PanierLigne($this->db))->definirQuantite($user->id, 1, 1);

        return (new Commande($this->db))->passerCommande($user->id, 'Lot II A 12, Antananarivo')->id;
    }

    private function produits(): ProduitController
    {
        return new ProduitController($this->app, $this->db, $this->auth, $this->flash);
    }

    private function commandes(): CommandeController
    {
        $notification = new NotificationCommande($this->db, $this->emailSimule);

        return new CommandeController($this->app, $this->db, $this->auth, $this->flash, $notification);
    }

    // ===================== Besoin 2 : autorisation =====================

    public function testClientGets403OnAdminPages(): void
    {
        $this->connecter('client@example.com');
        $this->app->expects($this->once())->method('render')->with('errors/403');
        $this->app->expects($this->once())->method('halt')->with(403);

        (new AdminMiddleware($this->app, $this->auth))->before([]);
    }

    public function testClientGets403JsonOnAdminApi(): void
    {
        $this->connecter('client@example.com');
        $this->request->url = '/api/admin/commandes';
        $this->app->expects($this->once())->method('halt')->with(403, $this->stringContains('administrateurs'));

        (new AdminMiddleware($this->app, $this->auth))->before([]);
    }

    public function testAdminPasses(): void
    {
        $this->connecter('admin@gmail.com');
        $this->app->expects($this->never())->method('halt');

        (new AdminMiddleware($this->app, $this->auth))->before([]);
    }

    public function testGuestGets401JsonOnApi(): void
    {
        $this->request->url = '/api/commandes';
        $this->app->expects($this->once())->method('halt')->with(401, $this->stringContains('Connexion requise'));

        (new AuthMiddleware($this->app, $this->auth, new Config(['app' => ['base_url' => '/']])))->before([]);
    }

    public function testRoleChangeIsCheckedOnTheServer(): void
    {
        $admin = $this->connecter('admin@gmail.com');
        $client = $this->createUser('client@example.com');
        $controller = new UtilisateurController($this->app, $this->db, $this->auth, $this->flash);

        $this->post(['role' => 'client']);
        $controller->changerRole((string) $admin->id);
        $this->assertSame(422, $this->response->status(), 'pas de changement de son propre rôle');

        $this->post(['role' => 'superadmin']);
        $controller->changerRole((string) $client->id);
        $this->assertSame(422, $this->response->status(), 'rôle inconnu refusé');
        $this->assertSame('client', $this->db->fetchField('SELECT role FROM user WHERE id = ?', [$client->id]));
    }

    public function testRoleChangeReturnsToTheSameList(): void
    {
        $this->connecter('admin@gmail.com');
        $client = $this->createUser('client@example.com');
        $this->request->query = new Collection(['q' => 'client', 'page' => '2']);
        $this->post(['role' => 'admin']);
        $this->app->expects($this->once())->method('redirect')->with('/admin/utilisateurs?q=client&page=2');

        (new UtilisateurController($this->app, $this->db, $this->auth, $this->flash))->changerRole((string) $client->id);

        $this->assertSame('admin', $this->db->fetchField('SELECT role FROM user WHERE id = ?', [$client->id]));
    }

    // ===================== Journal des actions sensibles =====================

    public function testRoleChangeIsLoggedOnlyWhenTheRoleChanges(): void
    {
        $this->connecter('admin@gmail.com');
        $client = $this->createUser('client@example.com');
        $controller = new UtilisateurController($this->app, $this->db, $this->auth, $this->flash);

        $this->post(['role' => 'client']);
        $controller->changerRole((string) $client->id);
        $this->post(['role' => 'gestionnaire']);
        $controller->changerRole((string) $client->id);

        $lignes = $this->db->fetchAll("SELECT * FROM journal_action WHERE action = 'changement_role'");
        $this->assertCount(1, $lignes);
        $this->assertSame('admin@gmail.com', $lignes[0]['email']);
        $this->assertSame('client@example.com : Client → Gestionnaire', $lignes[0]['detail']);
    }

    public function testFailedLoginIsLoggedWithoutAnyPassword(): void
    {
        $this->auth->attempt('Alice@Example.com', 'mot-de-passe-secret', '10.0.0.1');
        // Mot de passe tapé par erreur dans le champ e-mail
        $this->auth->attempt('mot-de-passe-secret', 'x', '10.0.0.1');

        $lignes = $this->db->fetchAll('SELECT * FROM journal_action ORDER BY id');
        $this->assertCount(2, $lignes);
        $this->assertSame('alice@example.com', $lignes[0]['email']);
        $this->assertSame('10.0.0.1', $lignes[0]['adresse_ip']);
        $this->assertStringNotContainsString('mot-de-passe-secret', (string) json_encode($lignes));
    }

    public function testJournalFiltersAndPages(): void
    {
        $admin = $this->connecter('admin@gmail.com');
        $journal = new JournalAction($this->db);
        for ($i = 1; $i <= 21; $i++) {
            $journal->enregistrer('produit', $i, 'suppression', $admin->id, 'Produit ' . $i);
        }
        $journal->connexionEchouee('bob@example.com', '10.0.0.1');
        $this->db->runQuery("UPDATE journal_action SET cree_le = '2026-01-15 10:00:00' WHERE action = 'connexion_echouee'");

        $resultats = [];
        $this->app->method('render')->willReturnCallback(static function (string $vue, array $data) use (&$resultats): void {
            $resultats[] = [$data['total'], count($data['lignes'])];
        });
        $requetes = [
            [], ['page' => '2'], ['action' => 'connexion_echouee'], ['q' => 'bob'],
            ['du' => '2026-01-15', 'au' => '2026-01-15'], ['au' => '2026-01-14'], ['action' => 'inconnue'],
        ];
        foreach ($requetes as $requete) {
            $this->request->query = new Collection($requete);
            (new JournalController($this->app, $this->db))->liste();
        }

        $this->assertSame([[22, 20], [22, 2], [1, 1], [1, 1], [1, 1], [0, 0], [22, 20]], $resultats);
    }

    // ===================== Historique des statuts =====================

    public function testHistoryKeepsOldAndNewStatus(): void
    {
        $admin = $this->connecter('admin@gmail.com');
        $commande = new Commande($this->db);
        $commande->trouverPour($this->commandeDe($this->createUser('alice@example.com')), $admin);
        $commande->changerStatut('expediee', $admin->id);

        $lignes = $this->db->fetchAll('SELECT ancien_statut, statut FROM commande_historique ORDER BY id');
        $this->assertNull($lignes[0]['ancien_statut']);
        $this->assertSame('en_attente', $lignes[0]['statut']);
        $this->assertSame('en_attente', $lignes[1]['ancien_statut']);
        $this->assertSame('expediee', $lignes[1]['statut']);
    }

    public function testTwoChangesAtTheSameTimeCountOnlyOnce(): void
    {
        $admin = $this->connecter('admin@gmail.com');
        $id = $this->commandeDe($this->createUser('alice@example.com'));
        $stock = (int) $this->db->fetchField('SELECT stock FROM produit WHERE id = 1');

        // Deux pages ouvertes sur la même commande « En attente »
        $page1 = new Commande($this->db);
        $page1->trouverPour($id, $admin);
        $page2 = new Commande($this->db);
        $page2->trouverPour($id, $admin);
        $page1->changerStatut('annulee', $admin->id);
        try {
            $page2->changerStatut('annulee', $admin->id);
            $this->fail('la deuxième annulation doit être refusée');
        } catch (CommandeException $exception) {
            $this->assertStringContainsString('vient d\'être changé', $exception->getMessage());
        }

        $this->assertSame($stock + 1, (int) $this->db->fetchField('SELECT stock FROM produit WHERE id = 1'), 'stock rendu une seule fois');
    }

    // ===================== Rôle gestionnaire =====================

    private function connecterGestionnaire(): User
    {
        $gestionnaire = $this->connecter('gestionnaire@example.com');
        $gestionnaire->changerRole('gestionnaire');

        return $gestionnaire;
    }

    public function testGestionnaireGets403OnAdminPages(): void
    {
        $this->connecterGestionnaire();
        $this->app->expects($this->once())->method('render')->with('errors/403');
        $this->app->expects($this->once())->method('halt')->with(403);

        (new AdminMiddleware($this->app, $this->auth))->before([]);
    }

    public function testOnlyClientsCanUseTheCart(): void
    {
        $this->connecter('client@example.com');
        $this->app->expects($this->never())->method('halt');
        (new ClientMiddleware($this->app, $this->auth))->before([]);
    }

    public function testGestionnaireAndAdminCannotUseTheCart(): void
    {
        $this->app->expects($this->exactly(2))->method('halt')->with(403);

        $this->connecterGestionnaire();
        (new ClientMiddleware($this->app, $this->auth))->before([]);

        $this->connecter('admin@gmail.com');
        (new ClientMiddleware($this->app, $this->auth))->before([]);
    }

    public function testGestionnaireSeesAllOrdersReadOnly(): void
    {
        $alice = $this->createUser('alice@example.com');
        $id = $this->commandeDe($alice);
        $this->connecterGestionnaire();

        $this->app->expects($this->exactly(2))->method('render')->withConsecutive(
            ['boutique/commandes', $this->callback(static function (array $data) use ($id): bool {
                return count($data['commandes']) === 1 && (int) $data['commandes'][0]->id === $id;
            })],
            ['boutique/commande', $this->callback(static function (array $data): bool {
                return $data['peutAnnuler'] === false && $data['statutsSuivants'] === [];
            })]
        );

        $this->commandes()->mesCommandes();
        $this->commandes()->detail((string) $id);
        $this->assertSame(200, $this->response->status());
    }

    public function testGestionnaireCannotChangeAnOrderStatus(): void
    {
        $alice = $this->createUser('alice@example.com');
        $id = $this->commandeDe($alice);
        $this->connecterGestionnaire();

        // Le changement de statut est sous /admin : AdminMiddleware le refuse
        $this->app->expects($this->once())->method('halt')->with(403);
        (new AdminMiddleware($this->app, $this->auth))->before([]);

        $this->assertSame('en_attente', $this->db->fetchField('SELECT statut FROM commande WHERE id = ?', [$id]));
    }

    public function testAdminCanMakeSomeoneGestionnaireButNotHimself(): void
    {
        $admin = $this->connecter('admin@gmail.com');
        $client = $this->createUser('client@example.com');
        $controller = new UtilisateurController($this->app, $this->db, $this->auth, $this->flash);

        $this->post(['role' => 'gestionnaire']);
        $controller->changerRole((string) $client->id);
        $this->assertSame('gestionnaire', $this->db->fetchField('SELECT role FROM user WHERE id = ?', [$client->id]));

        $controller->changerRole((string) $admin->id);
        $this->assertSame(422, $this->response->status(), 'pas de changement de son propre rôle');
        $this->assertSame('admin', $this->db->fetchField('SELECT role FROM user WHERE id = ?', [$admin->id]));
    }

    public function testOtherClientsOrderIs404OnPageAndApi(): void
    {
        $alice = $this->createUser('alice@example.com');
        $id = $this->commandeDe($alice);
        $this->connecter('bob@example.com');

        $this->app->expects($this->once())->method('render')->with('errors/404');
        $this->commandes()->detail((string) $id);
        $this->assertSame(404, $this->response->status());

        $this->app->expects($this->once())->method('json')->with(['erreur' => 'Commande introuvable.'], 404);
        $this->commandes()->apiDetail((string) $id);
    }

    public function testOwnerCanCancelPendingOrder(): void
    {
        $alice = $this->connecter('alice@example.com');
        $id = $this->commandeDe($alice);
        $this->app->expects($this->once())->method('redirect')->with('/commandes/' . $id);

        $this->commandes()->annuler((string) $id);

        $this->assertSame('annulee', $this->db->fetchField('SELECT statut FROM commande WHERE id = ?', [$id]));
    }

    // ===================== Besoin 6 : formulaires =====================

    public function testAddToCartRefusesMoreThanStockAndKeepsInput(): void
    {
        $this->connecter('client@example.com');
        $stock = (int) $this->db->fetchField('SELECT stock FROM produit WHERE id = 1');
        $this->post(['quantite' => (string) ($stock + 1)]);
        $this->app->expects($this->once())->method('render')->with('boutique/produit', $this->callback(
            static function (array $data) use ($stock): bool {
                return $data['quantite'] === (string) ($stock + 1) && isset($data['erreurs']['quantite']);
            }
        ));

        $this->produits()->ajouterAuPanier('1');

        $this->assertSame(422, $this->response->status());
    }

    public function testAddToCartRedirectsToCart(): void
    {
        $user = $this->connecter('client@example.com');
        $this->post(['quantite' => '2']);
        $this->app->expects($this->once())->method('redirect')->with('/panier');

        $this->produits()->ajouterAuPanier('1');

        $this->assertSame(2, (new PanierLigne($this->db))->quantiteDe($user->id, 1));
    }

    public function testOrderFormValidatesAddressAndDoubleSubmitCreatesOneOrder(): void
    {
        $user = $this->connecter('client@example.com');
        (new PanierLigne($this->db))->definirQuantite($user->id, 1, 1);

        $this->post(['adresse' => 'Tana']);
        $this->commandes()->valider();
        $this->assertSame(422, $this->response->status());
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM commande'));

        $this->post(['adresse' => 'Lot II A 12, Antananarivo']);
        $this->app->expects($this->exactly(2))->method('redirect');
        $this->commandes()->valider();
        $this->commandes()->valider();

        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM commande'));
    }

    public function testProductFormKeepsInputAndRefusesDuplicateName(): void
    {
        $existant = (string) $this->db->fetchField('SELECT nom FROM produit WHERE id = 1');
        $this->post(['nom' => $existant, 'categorie_id' => '1', 'prix' => 'abc', 'stock' => '3', 'description' => '']);
        $this->app->expects($this->once())->method('render')->with('admin/produit_form', $this->callback(
            static function (array $data): bool {
                return $data['valeurs']['prix'] === 'abc' && isset($data['erreurs']['prix'], $data['erreurs']['nom']);
            }
        ));

        $this->produits()->creer();

        $this->assertSame(422, $this->response->status());
        $this->assertSame(30, (int) $this->db->fetchField('SELECT COUNT(*) FROM produit'));
    }

    public function testProductCreateUpdateSoftDelete(): void
    {
        $this->connecter('admin@gmail.com');
        $this->post(['nom' => 'Lampe solaire', 'categorie_id' => '3', 'prix' => '45000', 'stock' => '0', 'description' => '']);
        $this->app->expects($this->exactly(3))->method('redirect')
            ->withConsecutive(['/produits/31'], ['/produits/31'], ['/admin/produits']);

        $this->produits()->creer();

        $this->post(['nom' => 'Lampe solaire', 'categorie_id' => '3', 'prix' => '50000', 'stock' => '2', 'description' => 'LED']);
        $this->produits()->modifier('31');
        $this->assertSame(50000, (int) $this->db->fetchField('SELECT prix FROM produit WHERE id = 31'));

        $this->produits()->supprimer('31');
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM produit WHERE id = 31'), 'le produit reste en base');
        $this->assertNotNull($this->db->fetchField('SELECT supprime_le FROM produit WHERE id = 31'), 'supprime_le est renseigné');
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM journal_action WHERE ligne_id = 31 AND action = ?', ['suppression']));
    }

    // ===================== Besoin 7 : suppression =====================

    public function testRestoreFromTrash(): void
    {
        $this->connecter('admin@gmail.com');

        $this->post(['nom' => 'Lampe solaire', 'categorie_id' => '3', 'prix' => '45000', 'stock' => '0', 'description' => '']);
        $this->produits()->creer();
        $this->produits()->supprimer('31');
        $this->assertNotNull($this->db->fetchField('SELECT supprime_le FROM produit WHERE id = 31'));

        $this->app->expects($this->atLeastOnce())->method('redirect');
        $this->produits()->restaurer('31');
        $this->assertNull($this->db->fetchField('SELECT supprime_le FROM produit WHERE id = 31'));
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM journal_action WHERE ligne_id = 31 AND action = ?', ['restauration']));
    }

    public function testRestoreIsRefusedWhenTheNameIsTaken(): void
    {
        $this->connecter('admin@gmail.com');
        $nom = (string) $this->db->fetchField('SELECT nom FROM produit WHERE id = 1');
        $this->produits()->supprimer('1');
        $this->db->runQuery('UPDATE produit SET nom = ? WHERE id = 2', [$nom]);

        $this->produits()->restaurer('1');
        $this->assertSame(409, $this->response->status());
        $this->assertNotNull($this->db->fetchField('SELECT supprime_le FROM produit WHERE id = 1'));
    }

    public function testRestoreKeepsOrdersButNotCarts(): void
    {
        $alice = $this->createUser('alice@example.com');
        $id = $this->commandeDe($alice);
        (new PanierLigne($this->db))->definirQuantite($alice->id, 1, 2);
        $this->connecter('admin@gmail.com');

        $this->produits()->supprimer('1');
        $this->produits()->restaurer('1');

        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM commande_ligne WHERE commande_id = ? AND produit_id = 1', [$id]));
        $this->assertSame(0, (new PanierLigne($this->db))->quantiteDe($alice->id, 1));
    }

    public function testPermanentDeleteFromTrash(): void
    {
        $this->connecter('admin@gmail.com');

        $this->post(['nom' => 'Lampe solaire', 'categorie_id' => '3', 'prix' => '45000', 'stock' => '0', 'description' => '']);
        $this->produits()->creer();
        $this->produits()->supprimer('31');

        $this->app->expects($this->atLeastOnce())->method('redirect');
        $this->produits()->supprimerDefinitivement('31');
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM produit WHERE id = 31'));
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM journal_action WHERE ligne_id = 31 AND action = ?', ['suppression_definitive']));
    }

    public function testPermanentDeleteBlockedForOrderedProduct(): void
    {
        $this->connecter('admin@gmail.com');
        $this->commandeDe($this->createUser('alice@example.com'));
        $this->db->runQuery('UPDATE produit SET supprime_le = datetime(\'now\') WHERE id = 1');

        $this->app->expects($this->never())->method('redirect');
        $this->produits()->supprimerDefinitivement('1');
        $this->assertSame(409, $this->response->status());
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM produit WHERE id = 1'));
    }

    public function testRestoreNonDeletedProductReturns404(): void
    {
        $this->connecter('admin@gmail.com');
        $this->app->expects($this->once())->method('render')->with('errors/404');
        $this->produits()->restaurer('1');
        $this->assertSame(404, $this->response->status());
    }

    public function testSoftDeleteLogsAction(): void
    {
        $this->connecter('admin@gmail.com');
        $this->produits()->supprimer('2');
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM journal_action WHERE table_cible = ? AND action = ?', ['produit', 'suppression']));
    }

    // ===================== Besoin 8 : tableau de bord =====================

    public function testTableauDeBordRendersWithData(): void
    {
        $this->connecter('admin@gmail.com');
        $this->createUser('client@example.com');
        $this->app->expects($this->once())->method('render')->with(
            'admin/tableau_de_bord',
            $this->callback(static function (array $data): bool {
                return isset($data['indicateurs'], $data['commandesParStatut'], $data['alertes'], $data['commandesRecentes'], $data['ventesParJour'])
                    && $data['indicateurs']['produits_actifs'] === 30
                    && $data['indicateurs']['clients'] >= 1
                    && $data['periode'] === 30;
            })
        );

        (new TableauBordController($this->app, $this->db))->index();
    }

    public function testDashboardTotalIsTheSameAsTheOrderList(): void
    {
        $this->connecter('admin@gmail.com');
        $alice = $this->createUser('alice@example.com');
        $this->commandeDe($alice);
        $this->commandeDe($alice);
        // Une vieille commande, hors des 7 derniers jours
        $ancienne = $this->commandeDe($alice);
        $this->db->runQuery("UPDATE commande SET cree_le = datetime('now', '-20 days') WHERE id = ?", [$ancienne]);

        $donnees = [];
        $this->request->query = new Collection(['periode' => '7']);
        $this->app->method('render')->willReturnCallback(static function (string $vue, array $data) use (&$donnees): void {
            $donnees = $data;
        });
        (new TableauBordController($this->app, $this->db))->index();

        $this->assertSame(2, $donnees['indicateurs']['commandes']);
        $this->assertSame(2, $donnees['indicateurs']['commandes_jour'], 'la 3e commande a 20 jours');
        $filtres = ['q' => '', 'statut' => '', 'du' => $donnees['du'], 'au' => ''];
        $this->assertSame($donnees['indicateurs']['commandes'], (new Commande($this->db))->compter($filtres, null), 'même total que la liste');
    }

    public function testOrderListDateFilter(): void
    {
        $this->connecter('admin@gmail.com');
        $alice = $this->createUser('alice@example.com');
        $this->commandeDe($alice);
        $aujourdhui = (string) $this->db->fetchField("SELECT DATE('now')");
        $demain = (string) $this->db->fetchField("SELECT DATE('now', '+1 day')");

        $totaux = [];
        $this->app->method('render')->willReturnCallback(static function (string $vue, array $data) use (&$totaux): void {
            $totaux[] = $data['total'];
        });
        foreach ([['du' => $aujourdhui], ['du' => $demain], ['au' => $aujourdhui], ['du' => '2026-13-45']] as $query) {
            $this->request->query = new Collection($query);
            $this->commandes()->adminListe();
        }

        $this->assertSame([1, 0, 1, 1], $totaux, 'une date invalide est ignorée');
    }

    public function testTableauDeBordWithPeriodFilter(): void
    {
        $this->connecter('admin@gmail.com');
        $this->request->query = new Collection(['periode' => '7']);
        $this->app->expects($this->once())->method('render')->with(
            'admin/tableau_de_bord',
            $this->callback(static function (array $data): bool {
                return $data['periode'] === 7;
            })
        );

        (new TableauBordController($this->app, $this->db))->index();
    }

    public function testTableauDeBordInvalidPeriodDefaultsTo30(): void
    {
        $this->connecter('admin@gmail.com');
        $this->request->query = new Collection(['periode' => '999']);
        $this->app->expects($this->once())->method('render')->with(
            'admin/tableau_de_bord',
            $this->callback(static function (array $data): bool {
                return $data['periode'] === 30;
            })
        );

        (new TableauBordController($this->app, $this->db))->index();
    }

    public function testTableauDeBordAlertesShowLowStock(): void
    {
        $this->connecter('admin@gmail.com');
        $this->db->runQuery('UPDATE produit SET stock = 5 WHERE id = 1');
        $this->db->runQuery('UPDATE produit SET stock = 6 WHERE id = 2');
        $this->db->runQuery('UPDATE produit SET stock = 1, supprime_le = cree_le WHERE id = 3');

        $alertes = $this->alertes();
        $this->assertSame(1, $alertes['stock_bas'], '6 = pas bas, corbeille = pas comptée');
        $this->assertSame(3, $alertes['rupture']);

        // Le lien de l'alerte ouvre une liste avec le même nombre de produits
        $filtres = ['q' => '', 'categorie' => '', 'tri' => '', 'ordre' => ''];
        $this->assertSame(1, (new Produit($this->db))->compter($filtres + ['dispo' => 'bas']));
        $this->assertSame(3, (new Produit($this->db))->compter($filtres + ['dispo' => '0']));
    }

    public function testLateOrdersAlert(): void
    {
        $this->connecter('admin@gmail.com');
        $alice = $this->createUser('alice@example.com');
        $dates = ['-3 days', '-1 day', '-3 days'];
        foreach ($dates as $date) {
            $id = $this->commandeDe($alice);
            $this->db->runQuery("UPDATE commande SET cree_le = datetime('now', ?) WHERE id = ?", [$date, $id]);
        }
        $this->db->runQuery("UPDATE commande SET statut = 'expediee' WHERE id = 3");

        $this->assertSame(1, $this->alertes()['retard'], 'ni la récente, ni celle déjà expédiée');
        $filtres = ['q' => '', 'statut' => '', 'tri' => '', 'ordre' => '', 'retard' => '1'];
        $retard = (new Commande($this->db))->lister($filtres, null, 0, 10);
        $this->assertCount(1, $retard);
        $this->assertSame(1, (int) $retard[0]->id);
        $this->assertTrue($retard[0]->estEnRetard());
    }

    private function alertes(): array
    {
        $alertes = [];
        $this->app->method('render')->willReturnCallback(static function (string $vue, array $data) use (&$alertes): void {
            $alertes = $data['alertes'];
        });
        (new TableauBordController($this->app, $this->db))->index();

        return $alertes;
    }

    // ===================== Notifications =====================

    public function testClientIsToldOfStatusChangeUnlessTheyRefused(): void
    {
        $alice = $this->createUser('alice@example.com');
        $id = $this->commandeDe($alice);
        $this->connecter('admin@gmail.com');

        $this->post(['statut' => 'expediee']);
        $this->commandes()->changerStatut((string) $id);
        $this->assertStringContainsString('À : alice@example.com', $this->emails());
        $this->assertStringContainsString('Expédiée', $this->emails());

        $alice->modifierPreferences('fr', false);
        $this->post(['statut' => 'livree']);
        $this->commandes()->changerStatut((string) $id);
        $this->assertStringNotContainsString('Livrée', $this->emails());
    }

    // ===================== Besoin 10 : retour utilisateur =====================

    public function testFlashMessageIsShownOnlyOnce(): void
    {
        $this->flash->succes('Enregistré.');
        $this->flash->erreur('Problème.');

        $this->assertSame([
            ['type' => 'succes', 'texte' => 'Enregistré.'],
            ['type' => 'erreur', 'texte' => 'Problème.'],
        ], $this->flash->lire());
        $this->assertSame([], $this->flash->lire(), 'déjà affiché : effacé');
    }

    public function testEachActionGivesFeedback(): void
    {
        $this->connecter('client@example.com');
        $nom = (string) $this->db->fetchField('SELECT nom FROM produit WHERE id = 1');

        $this->post(['quantite' => '1']);
        $this->produits()->ajouterAuPanier('1');
        $this->assertSame([['type' => 'succes', 'texte' => '« ' . $nom . ' » ajouté au panier.']], $this->flash->lire());

        $this->post(['adresse' => 'Lot II A 12, Antananarivo']);
        $this->commandes()->valider();
        $messages = $this->flash->lire();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('est enregistrée', $messages[0]['texte']);
    }

    public function testFailedFormGivesNoSuccessMessage(): void
    {
        $this->connecter('client@example.com');
        $this->post(['quantite' => '0']);

        $this->produits()->ajouterAuPanier('1');

        $this->assertSame(422, $this->response->status());
        $this->assertSame([], $this->flash->lire());
    }
}
