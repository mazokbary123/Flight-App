<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Auth\User;
use App\Model\Post;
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

        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec((string) file_get_contents(dirname(__DIR__, 2) . '/migrations/20261205193000_create_auth_tables.sql'));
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

    public function testWelcomeAndPosts(): void
    {
        $this->render('welcome', ['message' => self::XSS, 'env' => 'test', 'debug' => true]);

        $post = new Post($this->db);
        $post->id = 7;
        $post->title = self::XSS;
        $post->content = self::XSS;
        $post->created_at = '2026-12-05 10:00:00';

        $index = $this->render('posts/index', ['posts' => [$post]]);
        $this->assertStringContainsString('href="/posts/7"', $index);
        $this->assertStringContainsString('No posts yet.', $this->render('posts/index', ['posts' => []]));

        $show = $this->render('posts/show', ['post' => $post]);
        $this->assertStringContainsString('Created 2026-12-05 10:00:00', $show);
    }
}
