<?php

declare(strict_types=1);

namespace App\Controller\Auth;

use App\Controller\BaseController;
use App\Model\Auth\User;
use App\Utils\Auth;
use App\Utils\AuthValidator;
use App\Utils\Flash;
use App\Utils\LiensCompte;
use flight\database\SimplePdo;
use flight\Engine;
use PDOException;


class RegisterController extends BaseController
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

    public function show(): void
    {
        $this->app->render('auth/register', ['errors' => [], 'old' => ['email' => '']]);
    }

    public function store(): void
    {
        $email = trim($this->input('email'));
        $password = $this->input('password');

        $errors = AuthValidator::email($email)
            + AuthValidator::newPassword($password, $this->input('password_confirmation'));

        if ($errors === [] && (new User($this->db))->emailExists($email)) {
            $errors['email'] = 'Un compte existe déjà avec cette adresse. Connectez-vous ou utilisez « Mot de passe oublié ».';
        }

        $user = null;
        if ($errors === []) {
            $user = $this->createUser($email, $password);
            if ($user === null) {
                $errors['email'] = 'Un compte existe déjà avec cette adresse.';
            }
        }

        if ($user === null) {
            $this->renderWithStatus('auth/register', ['errors' => $errors, 'old' => ['email' => $email]], 422);
            return;
        }

        $this->liens->verification($user, $user->email);
        $this->auth->login($user);
        $this->flash->succes('Votre compte est créé. Bienvenue ! Un lien de vérification a été envoyé à ' . $user->email . '.');
        $this->app->redirect('/');
    }

    /** null si la contrainte UNIQUE refuse un doublon (double envoi simultané). */
    private function createUser(string $email, string $password): ?User
    {
        try {
            return (new User($this->db))->register($email, $password);
        } catch (PDOException $e) {
            return null;
        }
    }
}
