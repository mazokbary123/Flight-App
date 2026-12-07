<?php

declare(strict_types=1);

namespace Tests\Unit\Boutique;

use App\Controller\Auth\UtilisateurController;
use App\Controller\Boutique\ProduitController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Model\Auth\User;
use App\Utils\Config;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use Tests\Unit\Auth\AuthTestCase;

/**
 * Contrôleurs et middlewares de la boutique : droits, formulaires.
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

    private function produits(): ProduitController
    {
        return new ProduitController($this->app, $this->db);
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
        $controller = new UtilisateurController($this->app, $this->db, $this->auth);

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

        (new UtilisateurController($this->app, $this->db, $this->auth))->changerRole((string) $client->id);

        $this->assertSame('admin', $this->db->fetchField('SELECT role FROM user WHERE id = ?', [$client->id]));
    }

    // ===================== Besoin 6 : formulaires =====================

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

    public function testProductCreateUpdateDelete(): void
    {
        $this->post(['nom' => 'Lampe solaire', 'categorie_id' => '3', 'prix' => '45000', 'stock' => '0', 'description' => '']);
        $this->app->expects($this->exactly(3))->method('redirect')
            ->withConsecutive(['/produits/31'], ['/produits/31'], ['/admin/produits']);

        $this->produits()->creer();

        $this->post(['nom' => 'Lampe solaire', 'categorie_id' => '3', 'prix' => '50000', 'stock' => '2', 'description' => 'LED']);
        $this->produits()->modifier('31');
        $this->assertSame(50000, (int) $this->db->fetchField('SELECT prix FROM produit WHERE id = 31'));

        $this->produits()->supprimer('31');
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM produit WHERE id = 31'));
    }
}
