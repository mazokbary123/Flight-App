<?php

declare(strict_types=1);

namespace Tests\Unit\Boutique;

use App\Model\Auth\User;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;
use Tests\Unit\TestDatabase;

/**
 * Modèles de la boutique sur le vrai schéma + données de test (compte admin).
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

    public function testSeedAdminCanLogIn(): void
    {
        $admin = new User($this->db);
        $this->assertTrue($admin->authenticate('admin@gmail.com', 'admin1234'));
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($this->client()->isAdmin(), 'inscription = rôle client');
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

    public function testChangerRole(): void
    {
        $user = $this->client();
        $user->changerRole('admin');

        $this->assertSame('admin', $this->db->fetchField('SELECT role FROM user WHERE id = ?', [$user->id]));
    }
}
