<?php

declare(strict_types=1);

namespace App\Controller\Auth;

use App\Controller\BaseController;
use App\Model\Auth\DemandeLien;
use App\Model\Auth\JetonCompte;
use App\Model\Auth\User;
use App\Model\Boutique\JournalAction;
use App\Utils\AuthValidator;
use App\Utils\Flash;
use App\Utils\LiensCompte;
use flight\database\SimplePdo;
use flight\Engine;

/** Mot de passe oublié : demande d'un lien par e-mail, puis nouveau mot de passe. */
class PasswordResetController extends BaseController
{
    // Même message que le compte existe ou non
    public const LIEN_ENVOYE = 'Si un compte existe avec cette adresse, un lien vient d\'être envoyé. Il est valable 30 minutes.';
    public const TROP_DE_DEMANDES = 'Trop de demandes. Réessayez dans une heure.';
    public const LIEN_INVALIDE = 'Ce lien a expiré ou a déjà été utilisé. Demandez un nouveau lien.';

    private SimplePdo $db;
    private Flash $flash;
    private LiensCompte $liens;

    public function __construct(Engine $app, SimplePdo $db, Flash $flash, LiensCompte $liens)
    {
        parent::__construct($app);
        $this->db = $db;
        $this->flash = $flash;
        $this->liens = $liens;
    }

    /** GET /forgot-password */
    public function show(): void
    {
        $this->app->render('auth/forgot_password', ['errors' => [], 'old' => ['email' => '']]);
    }

    /** POST /forgot-password : envoyer le lien */
    public function demander(): void
    {
        $email = trim($this->input('email'));
        $errors = AuthValidator::email($email);
        if ($errors !== []) {
            $this->afficherDemande($errors, $email, 422);
            return;
        }

        $ip = $this->app->request()->ip;
        $demande = new DemandeLien($this->db);
        if ($demande->estBloquee($email, $ip)) {
            $this->afficherDemande(['email' => self::TROP_DE_DEMANDES], $email, 429);
            return;
        }
        $demande->enregistrer($email, $ip);

        $user = new User($this->db);
        if ($user->findByEmail($email)) {
            $this->liens->motDePasse($user);
        }

        $this->flash->succes(self::LIEN_ENVOYE);
        $this->app->redirect('/login');
    }

    /** GET /reset-password?jeton=... */
    public function formulaire(): void
    {
        $jeton = $this->query('jeton');
        if ($this->compteDuJeton(new JetonCompte($this->db), $jeton) === null) {
            $this->lienInvalide();
            return;
        }

        $this->app->render('auth/reset_password', ['errors' => [], 'jeton' => $jeton]);
    }

    /** POST /reset-password */
    public function reinitialiser(): void
    {
        $jeton = $this->input('jeton');
        $ligne = new JetonCompte($this->db);
        $user = $this->compteDuJeton($ligne, $jeton);
        if ($user === null) {
            $this->lienInvalide();
            return;
        }

        $password = $this->input('password');
        $errors = AuthValidator::newPassword($password, $this->input('password_confirmation'));
        if ($errors !== []) {
            $this->renderWithStatus('auth/reset_password', ['errors' => $errors, 'jeton' => $jeton], 422);
            return;
        }

        if (!$ligne->consommer()) {
            $this->lienInvalide();
            return;
        }

        $user->changePassword($password);
        // Avoir reçu le lien prouve que l'adresse appartient bien à cette personne
        $user->confirmerEmail($user->email);
        (new JournalAction($this->db))->enregistrer('user', $user->id, 'mot_de_passe_reinitialise', $user->id, '');

        $this->flash->succes('Mot de passe changé : connectez-vous avec le nouveau mot de passe.');
        $this->app->redirect('/login');
    }

    /** Le compte lié à ce jeton, ou null si le lien n'est plus bon. */
    private function compteDuJeton(JetonCompte $ligne, string $jeton): ?User
    {
        $user = new User($this->db);
        if (!$ligne->trouverValable(JetonCompte::MOT_DE_PASSE, $jeton) || !$user->findById($ligne->user_id)) {
            return null;
        }

        // L'adresse a changé depuis l'envoi : le lien parti à l'ancienne adresse ne marche plus
        return $user->email === $ligne->email ? $user : null;
    }

    private function lienInvalide(): void
    {
        $this->afficherDemande(['email' => self::LIEN_INVALIDE], '', 410);
    }

    private function afficherDemande(array $errors, string $email, int $status): void
    {
        $this->renderWithStatus('auth/forgot_password', ['errors' => $errors, 'old' => ['email' => $email]], $status);
    }
}
