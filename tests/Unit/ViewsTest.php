<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Auth\User;
use App\Utils\ViewFactory;
use flight\database\SimplePdo;
use flight\template\View;
use PHPUnit\Framework\TestCase;

/**
 * Affiche chaque vue HTML + PHP avec des données d'exemple :
 * aucune erreur, données échappées, éléments attendus présents.
 * (PHPStan n'analyse pas app/views/ : ce test le remplace.)
 */
class ViewsTest extends TestCase
{
    private const XSS = '<script>alert(1)</script>';

    /** @var View */
    private $view;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->view = ViewFactory::configure(new View(dirname(__DIR__, 2) . '/app/views'), '/', 'nonce-123', 'test');
        $this->view->set(['csrf_token' => 'csrf-abc', 'current_user' => null]);

        $this->db = TestDatabase::create();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function render(string $template, array $data): string
    {
        $html = $this->view->fetch($template, $data);

        $this->assertStringStartsWith('<!DOCTYPE html>', ltrim($html));
        $this->assertStringContainsString('</html>', $html);
        $this->assertStringNotContainsString(self::XSS, $html, 'Toute donnée affichée doit passer par $e()');
        $this->assertStringContainsString('nonce="nonce-123"', $html);

        return $html;
    }

    public function testLoginShowsErrorAndKeepsEmail(): void
    {
        $html = $this->render('auth/login', ['error' => self::XSS, 'old' => ['email' => self::XSS]]);

        $this->assertStringContainsString('<title>Connexion · Flight-App</title>', $html);
        $this->assertStringContainsString('name="_csrf" value="csrf-abc"', $html);
        $this->assertStringContainsString('<p class="alert-error" role="alert"><strong>Erreur :</strong> &lt;script&gt;alert(1)&lt;/script&gt;</p>', $html);
        $this->assertStringContainsString('action="/login"', $html);
        $this->assertStringContainsString('href="/forgot-password"', $html);
    }

    public function testRegisterLinksErrorToField(): void
    {
        $html = $this->render('auth/register', [
            'errors' => ['email' => 'Adresse invalide.'],
            'old' => ['email' => 'bob@example.com'],
        ]);

        $this->assertStringContainsString('value="bob@example.com"', $html);
        $this->assertStringContainsString('aria-invalid="true" aria-describedby="email-error"', $html);
        $this->assertStringContainsString('<span class="error" id="email-error">Adresse invalide.</span>', $html);
        $this->assertStringContainsString('id="password-hint"', $html, 'Aide affichée quand il n\'y a pas d\'erreur');
    }

    public function testForgotPasswordHasNewPasswordFields(): void
    {
        $html = $this->render('auth/forgot_password', ['errors' => [], 'old' => ['email' => '']]);

        $this->assertStringContainsString('action="/forgot-password"', $html);
        $this->assertStringContainsString('name="password_confirmation"', $html);
    }

    public function testAccountAndHeaderForLoggedInUser(): void
    {
        $user = (new User($this->db))->register('alice@example.com', 'secret-123');
        $this->view->set(['current_user' => $user]);

        $html = $this->render('account/index', ['user' => $user]);

        $this->assertStringContainsString('alice@example.com', $html);
        $this->assertStringContainsString('Membre depuis le ' . gmdate('d/m/Y'), $html);
        $this->assertStringContainsString('action="/logout"', $html);
    }

    public function testGuestHeaderHasNoLogout(): void
    {
        $html = $this->render('auth/login', ['error' => null, 'old' => ['email' => '']]);

        $this->assertStringNotContainsString('/logout', $html);
    }

    public function testWelcome(): void
    {
        $this->render('welcome', ['message' => self::XSS, 'env' => 'test', 'debug' => true]);
    }

    public function testMenuDependsOnRole(): void
    {
        $client = $this->client();
        $this->view->set(['current_user' => $client]);
        $home = $this->render('home', ['user' => $client]);
        $this->assertStringContainsString('href="/">Accueil</a>', $home);
        $this->assertStringNotContainsString('/admin/', $home);

        $admin = $this->admin();
        $this->view->set(['current_user' => $admin]);
        $home = $this->render('home', ['user' => $admin]);
        $this->assertStringContainsString('href="/admin/utilisateurs"', $home);

        // Menu admin : pas de liens du menu client
        $page = $this->render('errors/403', []);
        $this->assertStringContainsString('href="/admin/utilisateurs">Autorisations</a>', $page);
        $this->assertStringNotContainsString('>Accueil</a>', $page);
    }

    public function testErrorPages(): void
    {
        $this->assertStringContainsString('Page introuvable (404)', $this->render('errors/404', ['message' => self::XSS]));
        $this->assertStringContainsString('Accès refusé (403)', $this->render('errors/403', []));
    }

    public function testAdminPages(): void
    {
        $admin = $this->admin();
        $this->view->set(['current_user' => $admin]);

        $client = $this->client();
        $filtres = ['q' => '', 'role' => '', 'tri' => '', 'ordre' => ''];
        $html = $this->render('admin/utilisateurs', [
            'comptes' => (new User($this->db))->lister($filtres, 0, 20), 'total' => 2, 'page' => 1, 'nombreDePages' => 1,
            'filtres' => $filtres, 'moi' => $admin, 'erreurs' => [$client->id => self::XSS],
        ]);
        $this->assertStringContainsString('action="/admin/utilisateurs/' . $client->id . '/role?page=1"', $html);
        $this->assertStringNotContainsString('/admin/utilisateurs/' . $admin->id . '/role', $html, 'pas de formulaire pour soi-même');
    }

    private function client(): User
    {
        $client = new User($this->db);
        if (!$client->findByEmail('client@example.com')) {
            $client->register('client@example.com', 'secret-123');
        }

        return $client;
    }

    private function admin(): User
    {
        $admin = new User($this->db);
        $admin->findByEmail('admin@gmail.com');

        return $admin;
    }
}
