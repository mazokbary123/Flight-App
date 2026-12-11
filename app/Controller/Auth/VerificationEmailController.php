<?php

declare(strict_types=1);

namespace App\Controller\Auth;

use App\Controller\BaseController;
use App\Model\Auth\DemandeLien;
use App\Model\Auth\JetonCompte;
use App\Model\Auth\User;
use App\Model\Boutique\JournalAction;
use App\Utils\Auth;
use App\Utils\Flash;
use App\Utils\LiensCompte;
use flight\database\SimplePdo;
use flight\Engine;

/** Vérification de l'adresse e-mail : ouverture du lien reçu et renvoi du lien. */
class VerificationEmailController extends BaseController
{
    private SimplePdo $db;
    private Auth $auth;
    private Flash $flash;
    private LiensCompte $liens;

    public function __construct(Engine $app, SimplePdo $db, Auth $auth, Flash $flash, LiensCompte $liens)
    {
        parent::__construct($app);
        $this->db = $db;
        $this->auth = $auth;
        $this->flash = $flash;
        $this->liens = $liens;
    }

    /** GET /verifier-email?jeton=... (le lien marche aussi sans être connecté) */
    public function verifier(): void
    {
        if ($this->confirmer($this->query('jeton'))) {
            $this->flash->succes('Votre adresse e-mail est vérifiée.');
        } else {
            $this->flash->erreur(PasswordResetController::LIEN_INVALIDE);
        }
        $this->app->redirect('/account');
    }

    /** POST /account/renvoyer-lien */
    public function renvoyer(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $adresse = $user->adresseAVerifier();
        $ip = $this->app->request()->ip;
        $demande = new DemandeLien($this->db);
        if ($adresse === null) {
            $this->flash->succes('Votre adresse e-mail est déjà vérifiée.');
        } elseif ($demande->estBloquee($adresse, $ip)) {
            $this->flash->erreur(PasswordResetController::TROP_DE_DEMANDES);
        } else {
            $demande->enregistrer($adresse, $ip);
            $this->liens->verification($user, $adresse);
            $this->flash->succes('Un nouveau lien a été envoyé à ' . $adresse . '.');
        }
        $this->app->redirect('/account');
    }

    private function confirmer(string $jeton): bool
    {
        $ligne = new JetonCompte($this->db);
        $user = new User($this->db);
        if (!$ligne->trouverValable(JetonCompte::EMAIL, $jeton) || !$user->findById($ligne->user_id)) {
            return false;
        }

        $ancienne = $user->email;
        if (!$ligne->consommer() || !$user->confirmerEmail($ligne->email)) {
            return false;
        }
        if ($user->email !== $ancienne) {
            (new JournalAction($this->db))->enregistrer('user', $user->id, 'email_change', $user->id, $ancienne . ' → ' . $user->email);
        }

        return true;
    }
}
