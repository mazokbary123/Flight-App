<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Controller\Auth\AccountController;
use App\Model\Auth\User;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Besoin 9 : profil et paramètres (page « Mon compte »).
 */
class ProfilTest extends AuthTestCase
{
    private Request $request;
    private Response $response;

    /** @var Engine&MockObject */
    private $app;

    private User $alice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new Request();
        $this->request->method = 'POST';
        $this->request->ip = '10.0.0.1';
        $this->request->data = new Collection();
        $this->request->query = new Collection();
        $this->response = new Response();

        $this->app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request', 'response'])
            ->getMock();
        $this->app->method('request')->willReturn($this->request);
        $this->app->method('response')->willReturn($this->response);

        $this->alice = $this->createUser('alice@example.com', 'secret-123');
        $this->auth->login($this->alice);
    }

    private function post(array $data): void
    {
        $this->request->data = new Collection($data);
    }

    private function compte(): AccountController
    {
        return new AccountController($this->app, $this->db, $this->auth, $this->flash, $this->liens);
    }

    private function colonne(string $colonne): mixed
    {
        return $this->db->fetchField('SELECT ' . $colonne . ' FROM user WHERE id = ?', [$this->alice->id]);
    }

    public function testPasswordChangeNeedsTheOldPassword(): void
    {
        $avant = $this->colonne('mot_de_passe_hash');
        $this->post(['ancien_mot_de_passe' => 'mauvais', 'password' => 'nouveau-123', 'password_confirmation' => 'nouveau-123']);
        $this->app->expects($this->once())->method('render')->with('account/index', $this->callback(
            static function (array $data): bool {
                return isset($data['erreurs']['ancien_mot_de_passe']);
            }
        ));

        $this->compte()->modifierMotDePasse();

        $this->assertSame(422, $this->response->status());
        $this->assertSame($avant, $this->colonne('mot_de_passe_hash'), 'mot de passe inchangé');
    }

    public function testPasswordChangeWithTheOldPassword(): void
    {
        $this->post(['ancien_mot_de_passe' => 'secret-123', 'password' => 'nouveau-123', 'password_confirmation' => 'nouveau-123']);
        $this->app->expects($this->once())->method('redirect')->with('/account');

        $this->compte()->modifierMotDePasse();

        $this->assertTrue((new User($this->db))->authenticate('alice@example.com', 'nouveau-123'));
        $this->assertFalse((new User($this->db))->authenticate('alice@example.com', 'secret-123'));
    }

    public function testNameChangeDoesNotNeedThePassword(): void
    {
        $this->post(['nom' => '  Alice Rakoto ', 'email' => 'alice@example.com', 'mot_de_passe' => '']);
        $this->app->expects($this->once())->method('redirect')->with('/account');

        $this->compte()->modifierProfil();

        $this->assertSame('Alice Rakoto', $this->colonne('nom'));
    }

    public function testEmailChangeNeedsThePasswordAndAFreeAddress(): void
    {
        $this->createUser('bob@example.com');

        $this->post(['nom' => '', 'email' => 'alice2@example.com', 'mot_de_passe' => '']);
        $this->compte()->modifierProfil();
        $this->assertSame(422, $this->response->status(), 'sans mot de passe : refusé');

        $this->post(['nom' => '', 'email' => 'bob@example.com', 'mot_de_passe' => 'secret-123']);
        $this->compte()->modifierProfil();
        $this->assertSame(422, $this->response->status(), 'adresse déjà prise : refusée');
        $this->assertSame('alice@example.com', $this->colonne('email'));

        $this->post(['nom' => '', 'email' => ' Alice2@Example.com ', 'mot_de_passe' => 'secret-123']);
        $this->app->expects($this->once())->method('redirect')->with('/account');
        $this->compte()->modifierProfil();
        $this->assertSame('alice@example.com', $this->colonne('email'), 'ancienne adresse gardée jusqu\'à la confirmation');
        $this->assertSame('alice2@example.com', $this->colonne('email_en_attente'));
        $this->assertStringContainsString('À : alice2@example.com', $this->emails());
    }

    public function testRoleCannotBeChangedFromTheProfile(): void
    {
        $this->post(['nom' => 'Alice', 'email' => 'alice@example.com', 'role' => 'admin']);

        $this->compte()->modifierProfil();

        $this->assertSame('client', $this->colonne('role'));
    }

    public function testPreferencesAreKeptInTheDatabase(): void
    {
        $this->post(['langue' => 'mg']);
        $this->app->expects($this->once())->method('redirect')->with('/account');

        $this->compte()->modifierPreferences();

        // Après déconnexion, le compte relu en base garde ses préférences
        $this->auth->logout();
        $relu = new User($this->db);
        $relu->findByEmail('alice@example.com');
        $this->assertSame('mg', $relu->preferences()->langue);
        $this->assertFalse($relu->preferences()->veutDesNotifications(), 'case non cochée = pas de notifications');
    }

    public function testUnknownLanguageIsRefused(): void
    {
        $this->post(['langue' => 'xx', 'notifications' => '1']);

        $this->compte()->modifierPreferences();

        $this->assertSame(422, $this->response->status());
        $this->assertSame('fr', $this->alice->preferences()->langue);
        $this->assertTrue($this->alice->preferences()->veutDesNotifications(), 'activées par défaut');
    }

    public function testPreferencesOfSomeoneElseAreNotChanged(): void
    {
        $bob = $this->createUser('bob@example.com');
        $this->post(['langue' => 'en', 'user_id' => (string) $bob->id]);
        $this->compte()->modifierPreferences();
        $this->post(['langue' => 'mg']);
        $this->compte()->modifierPreferences();

        $this->assertSame('fr', $bob->preferences()->langue);
        $this->assertSame('mg', $this->alice->preferences()->langue, 'deuxième choix : même ligne modifiée');
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM preference_utilisateur WHERE user_id = ?', [$this->alice->id]));
    }

    public function testSuccessMessageIsShownOnTheNextPage(): void
    {
        $this->post(['langue' => 'en', 'notifications' => '1']);

        $this->compte()->modifierPreferences();

        $this->assertSame([['type' => 'succes', 'texte' => 'Vos préférences ont été enregistrées.']], $this->flash->lire());
    }
}
