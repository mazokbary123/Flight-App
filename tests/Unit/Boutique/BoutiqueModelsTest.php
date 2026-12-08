<?php

declare(strict_types=1);

namespace Tests\Unit\Boutique;

use App\Model\Auth\User;
use App\Model\Boutique\Commande;
use App\Model\Boutique\CommandeException;
use App\Model\Boutique\PanierLigne;
use App\Model\Boutique\Produit;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;
use Tests\Unit\TestDatabase;

/**
 * Modèles de la boutique sur le vrai schéma + données de test (30 produits, 4 catégories, admin).
 */
class BoutiqueModelsTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();
    }

    private function client(string $email = 'client@example.com'): User
    {
        return (new User($this->db))->register($email, 'secret-123');
    }

    private function admin(): User
    {
        $admin = new User($this->db);
        $admin->findByEmail('admin@gmail.com');

        return $admin;
    }

    private function stock(int $produitId): int
    {
        return (int) $this->db->fetchField('SELECT stock FROM produit WHERE id = ?', [$produitId]);
    }

    private function filtresProduit(array $changements = []): array
    {
        return $changements + ['q' => '', 'categorie' => '', 'dispo' => '', 'tri' => '', 'ordre' => ''];
    }

    public function testSeedAdminCanLogIn(): void
    {
        $admin = new User($this->db);
        $this->assertTrue($admin->authenticate('admin@gmail.com', 'admin1234'));
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($this->client()->isAdmin(), 'inscription = rôle client');
    }

    public function testListSortsTheWholeTableNotOnlyThePage(): void
    {
        $produit = new Produit($this->db);
        $filtres = $this->filtresProduit(['tri' => 'prix', 'ordre' => 'desc']);

        $this->assertSame(30, $produit->compter($filtres));
        $page1 = $produit->lister($filtres, 0, 5);
        $page2 = $produit->lister($filtres, 5, 5);

        $this->assertCount(5, $page1);
        $this->assertSame((int) $this->db->fetchField('SELECT MAX(prix) FROM produit'), $page1[0]->prix);
        $this->assertGreaterThanOrEqual($page2[0]->prix, $page1[4]->prix);
        $this->assertNotEmpty($page1[0]->categorie_nom, 'catégorie par jointure');
    }

    public function testFilters(): void
    {
        $produit = new Produit($this->db);

        foreach ($produit->lister($this->filtresProduit(['categorie' => '1']), 0, 50) as $p) {
            $this->assertSame(1, $p->categorie_id);
        }
        $enStock = (int) $this->db->fetchField('SELECT COUNT(*) FROM produit WHERE stock > 0');
        $this->assertSame($enStock, $produit->compter($this->filtresProduit(['dispo' => '1'])));
        $this->assertSame(0, $produit->compter($this->filtresProduit(['q' => 'introuvable-xyz'])));

        // Un tri inconnu (venu de l'URL) est ignoré : tri par nom
        $liste = $produit->lister($this->filtresProduit(['tri' => 'mot_de_passe; DROP TABLE user']), 0, 30);
        $this->assertCount(30, $liste);
    }

    public function testUserListNeverReadsPasswordHash(): void
    {
        $this->client();
        $filtres = ['q' => '', 'role' => 'admin', 'tri' => '', 'ordre' => ''];
        $comptes = (new User($this->db))->lister($filtres, 0, 10);

        $this->assertCount(1, $comptes);
        $this->assertSame('admin@gmail.com', $comptes[0]->email);
        $this->assertNull($comptes[0]->mot_de_passe_hash);
    }

    public function testProduitCrud(): void
    {
        $donnees = ['nom' => 'Lampe solaire', 'categorie_id' => 3, 'prix' => 45000, 'stock' => 0, 'description' => ''];
        $produit = new Produit($this->db);
        $produit->creer($donnees);
        $id = $produit->id;
        $this->assertSame(31, $id);

        $this->assertTrue((new Produit($this->db))->nomExiste('Lampe solaire', 0));
        $this->assertFalse((new Produit($this->db))->nomExiste('Lampe solaire', $id), 'son propre nom est permis');

        $lu = new Produit($this->db);
        $this->assertTrue($lu->trouver($id));
        $this->assertSame('Maison', $lu->categorie_nom);
        $lu->modifier(['prix' => 50000] + $donnees);
        $this->assertSame(50000, (int) $this->db->fetchField('SELECT prix FROM produit WHERE id = ?', [$id]));

        $lu->supprimer();
        $this->assertFalse((new Produit($this->db))->trouver($id), 'trouver ne retourne plus un produit supprimé');
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM produit WHERE id = ?', [$id]), 'le produit reste en base');
    }

    public function testSoftDeleteAndRestore(): void
    {
        $donnees = ['nom' => 'Lampe solaire', 'categorie_id' => 3, 'prix' => 45000, 'stock' => 5, 'description' => ''];
        $produit = new Produit($this->db);
        $produit->creer($donnees);

        $produit->supprimer();
        $this->assertFalse((new Produit($this->db))->trouver($produit->id));
        $this->assertTrue((new Produit($this->db))->trouverSupprime($produit->id));

        $supprime = new Produit($this->db);
        $supprime->trouverSupprime($produit->id);
        $supprime->restaurer();
        $this->assertTrue((new Produit($this->db))->trouver($produit->id));
        $this->assertFalse((new Produit($this->db))->trouverSupprime($produit->id));
    }

    public function testPermanentDelete(): void
    {
        $donnees = ['nom' => 'Lampe solaire', 'categorie_id' => 3, 'prix' => 45000, 'stock' => 0, 'description' => ''];
        $produit = new Produit($this->db);
        $produit->creer($donnees);
        $id = $produit->id;

        $produit->supprimer();
        $supprime = new Produit($this->db);
        $supprime->trouverSupprime($id);
        $supprime->supprimerDefinitivement();
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM produit WHERE id = ?', [$id]));
    }

    public function testCorbeilleListAndCount(): void
    {
        $produit = new Produit($this->db);
        $this->assertSame(0, $produit->compterCorbeille());

        $p1 = new Produit($this->db);
        $p1->trouver(1);
        $p1->supprimer();

        $p2 = new Produit($this->db);
        $p2->trouver(2);
        $p2->supprimer();

        $corbeille = new Produit($this->db);
        $this->assertSame(2, $corbeille->compterCorbeille());
        $this->assertCount(2, $corbeille->listerCorbeille(0, 10));
    }

    public function testSoftDeleteExcludesFromListAndCount(): void
    {
        $filtres = $this->filtresProduit();
        $avant = (new Produit($this->db))->compter($filtres);

        $produit = new Produit($this->db);
        $produit->trouver(1);
        $produit->supprimer();

        $this->assertSame($avant - 1, (new Produit($this->db))->compter($filtres));
    }

    public function testOrderedProductCannotBeDeleted(): void
    {
        $user = $this->client();
        (new PanierLigne($this->db))->definirQuantite($user->id, 1, 1);
        (new Commande($this->db))->passerCommande($user->id, 'Lot II A 12, Antananarivo');

        $produit = new Produit($this->db);
        $produit->trouver(1);
        $this->assertTrue($produit->estDejaCommande());
    }

    public function testJournalAction(): void
    {
        $admin = $this->admin();
        $journal = new \App\Model\Boutique\JournalAction($this->db);
        $journal->enregistrer('produit', 1, 'suppression', $admin->id, 'T-shirt coton blanc');

        $actions = (new \App\Model\Boutique\JournalAction($this->db))->deLigne('produit', 1);
        $this->assertCount(1, $actions);
        $this->assertSame('suppression', $actions[0]->action);
        $this->assertSame('admin@gmail.com', $actions[0]->auteur_email);
    }

    public function testPasserCommandeDecrementsStockAndEmptiesCart(): void
    {
        $user = $this->client();
        $panier = new PanierLigne($this->db);
        $avant = $this->stock(1);
        $panier->definirQuantite($user->id, 1, 2);

        $commande = (new Commande($this->db))->passerCommande($user->id, 'Lot II A 12, Antananarivo');

        $this->assertSame($avant - 2, $this->stock(1));
        $this->assertSame([], $panier->lignesDe($user->id));
        $this->assertCount(1, $commande->lignes());
        $this->assertCount(1, $commande->historique());

        // Double envoi : le panier est vide, pas de 2e commande
        try {
            (new Commande($this->db))->passerCommande($user->id, 'Lot II A 12, Antananarivo');
            $this->fail('Une commande sur un panier vide doit être refusée.');
        } catch (CommandeException $exception) {
            $this->assertSame('Votre panier est vide.', $exception->getMessage());
        }
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM commande'));
    }

    public function testInsufficientStockCancelsEverything(): void
    {
        $user = $this->client();
        $panier = new PanierLigne($this->db);
        $panier->definirQuantite($user->id, 1, 1);
        $panier->definirQuantite($user->id, 2, 1);
        $this->db->runQuery('UPDATE produit SET stock = 0 WHERE id = 2');
        $avant = $this->stock(1);

        try {
            (new Commande($this->db))->passerCommande($user->id, 'Lot II A 12, Antananarivo');
            $this->fail('Stock insuffisant attendu.');
        } catch (CommandeException $exception) {
            $this->assertStringContainsString('Stock insuffisant', $exception->getMessage());
        }

        $this->assertSame($avant, $this->stock(1), 'transaction annulée');
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM commande'));
        $this->assertCount(2, $panier->lignesDe($user->id), 'le panier est conservé');
    }

    public function testOwnershipAndStatusChanges(): void
    {
        $alice = $this->client('alice@example.com');
        $bob = $this->client('bob@example.com');
        (new PanierLigne($this->db))->definirQuantite($alice->id, 1, 3);
        $avant = $this->stock(1);
        $id = (new Commande($this->db))->passerCommande($alice->id, 'Lot II A 12, Antananarivo')->id;

        $this->assertFalse((new Commande($this->db))->trouverPour($id, $bob), 'Bob ne voit pas la commande d\'Alice');
        $this->assertTrue((new Commande($this->db))->trouverPour($id, $this->admin()));

        $commande = new Commande($this->db);
        $this->assertTrue($commande->trouverPour($id, $alice));
        $this->assertTrue($commande->peutEtreAnnuleePar($alice));
        $this->assertFalse($commande->peutEtreAnnuleePar($bob));

        $commande->changerStatut('expediee', $this->admin()->id);
        $this->assertFalse($commande->peutEtreAnnuleePar($alice), 'expédiée : plus annulable');

        try {
            $commande->changerStatut('annulee', $this->admin()->id);
            $this->fail('Changement interdit attendu.');
        } catch (CommandeException $exception) {
            $this->assertStringContainsString('Impossible', $exception->getMessage());
        }

        $commande->changerStatut('livree', $this->admin()->id);
        $this->assertCount(3, $commande->historique());
        $this->assertSame($avant - 3, $this->stock(1));
    }

    public function testCancellationRestocks(): void
    {
        $user = $this->client();
        (new PanierLigne($this->db))->definirQuantite($user->id, 1, 2);
        $avant = $this->stock(1);
        $commande = (new Commande($this->db))->passerCommande($user->id, 'Lot II A 12, Antananarivo');

        $commande->changerStatut('annulee', $user->id);

        $this->assertSame($avant, $this->stock(1));
        $this->assertSame('annulee', $this->db->fetchField('SELECT statut FROM commande WHERE id = ?', [$commande->id]));
    }

    public function testChangerRole(): void
    {
        $user = $this->client();
        $user->changerRole('admin');

        $this->assertSame('admin', $this->db->fetchField('SELECT role FROM user WHERE id = ?', [$user->id]));
    }
}
