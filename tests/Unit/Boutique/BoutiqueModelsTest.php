<?php

declare(strict_types=1);

namespace Tests\Unit\Boutique;

use App\Model\Auth\User;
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
        $this->assertFalse((new Produit($this->db))->trouver($id));
    }

    public function testChangerRole(): void
    {
        $user = $this->client();
        $user->changerRole('admin');

        $this->assertSame('admin', $this->db->fetchField('SELECT role FROM user WHERE id = ?', [$user->id]));
    }
}
