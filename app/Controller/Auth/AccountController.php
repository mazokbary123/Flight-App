<?php

declare(strict_types=1);

namespace App\Controller\Auth;

use App\Controller\BaseController;
use App\Model\Auth\DemandeLien;
use App\Model\Auth\User;
use App\Model\Boutique\JournalAction;
use App\Utils\Auth;
use App\Utils\AuthValidator;
use App\Utils\Flash;
use App\Utils\LiensCompte;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * Besoin 9 : « Mon compte », profil et paramètres réunis sur une seule page (/account).
 * Protégé par AuthMiddleware : on ne modifie que son propre compte.
 */
class AccountController extends BaseController
{
    private SimplePdo $db;
    private Auth $auth;
    private Flash $flash;
    private LiensCompte $liens;

    public function __construct(Engine $app, SimplePdo $db, Auth $auth, Flash $flash, LiensCompte $liens)
    {
        parent::__construct($app);
        $this->db = $db;
        $this->liens = $liens;
        $this->auth = $auth;
        $this->flash = $flash;
    }

    /** GET /account */
    public function index(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $this->afficher($user, [], [], 200);
    }

    /** POST /account/profil : nom et adresse e-mail */
    public function modifierProfil(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $saisie = $this->inputs(['nom', 'email']);
        $erreurs = AuthValidator::nom($saisie['nom']) + AuthValidator::email($saisie['email']);

        // Changer d'e-mail = changer d'identifiant de connexion : on redemande le mot de passe actuel
        $nouvelEmail = User::normalizeEmail($saisie['email']);
        $changeEmail = $nouvelEmail !== $user->email;
        $ip = $this->app->request()->ip;
        if ($erreurs === [] && $changeEmail) {
            if (!$user->verifierMotDePasse($this->input('mot_de_passe'))) {
                $erreurs['mot_de_passe'] = 'Pour changer d\'adresse e-mail, entrez votre mot de passe actuel.';
            } elseif ($user->emailExists($nouvelEmail)) {
                $erreurs['email'] = 'Cette adresse est déjà utilisée par un autre compte.';
            } elseif ((new DemandeLien($this->db))->estBloquee($nouvelEmail, $ip)) {
                $erreurs['email'] = PasswordResetController::TROP_DE_DEMANDES;
            }
        }

        if ($erreurs !== []) {
            $this->afficher($user, $erreurs, $saisie, 422);
            return;
        }

        // Le rôle ne fait pas partie du formulaire : il ne peut pas être changé ici
        $user->modifierNom($saisie['nom']);
        if ($changeEmail) {
            $user->demanderNouvelEmail($nouvelEmail);
            (new DemandeLien($this->db))->enregistrer($nouvelEmail, $ip);
            $this->liens->verification($user, $nouvelEmail);
            $this->flash->succes('Un lien de confirmation a été envoyé à ' . $nouvelEmail
                . '. Votre adresse reste ' . $user->email . ' jusqu\'à la confirmation.');
        } else {
            $this->flash->succes('Vos informations ont été enregistrées.');
        }
        $this->app->redirect('/account');
    }

    /** POST /account/mot-de-passe : l'ancien mot de passe est obligatoire */
    public function modifierMotDePasse(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $erreurs = [];
        if (!$user->verifierMotDePasse($this->input('ancien_mot_de_passe'))) {
            $erreurs['ancien_mot_de_passe'] = 'Le mot de passe actuel est incorrect.';
        }
        $erreurs += AuthValidator::newPassword($this->input('password'), $this->input('password_confirmation'));

        if ($erreurs !== []) {
            $this->afficher($user, $erreurs, [], 422);
            return;
        }

        $user->changePassword($this->input('password'));
        (new JournalAction($this->db))->enregistrer('user', $user->id, 'mot_de_passe_change', $user->id, '');
        $this->flash->succes('Votre mot de passe a été changé.');
        $this->app->redirect('/account');
    }

    /** POST /account/preferences : langue et notifications, gardées en base */
    public function modifierPreferences(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $langue = $this->input('langue');
        if (!isset(User::LANGUES[$langue])) {
            $this->afficher($user, ['langue' => 'Choisissez une langue dans la liste.'], [], 422);
            return;
        }

        // Une case non cochée n'est pas envoyée par le navigateur
        $user->modifierPreferences($langue, $this->input('notifications') === '1');
        $this->flash->succes('Vos préférences ont été enregistrées.');
        $this->app->redirect('/account');
    }

    /** $saisie : nom et e-mail tapés, ré-affichés si le formulaire contient une erreur */
    private function afficher(User $user, array $erreurs, array $saisie, int $status): void
    {
        $this->renderWithStatus('account/index', [
            'user' => $user,
            'erreurs' => $erreurs,
            'saisie' => $saisie + ['nom' => (string) $user->nom, 'email' => $user->email],
        ], $status);
    }
}
