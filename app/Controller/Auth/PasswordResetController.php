<?php

declare(strict_types=1);

namespace App\Controller\Auth;

use App\Controller\BaseController;
use App\Model\Auth\User;
use App\Utils\AuthValidator;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;


class PasswordResetController extends BaseController
{
    public const UNKNOWN_EMAIL = 'Aucun compte n\'existe avec cette adresse.';

    private SimplePdo $db;
    private Flash $flash;

    public function __construct(Engine $app, SimplePdo $db, Flash $flash)
    {
        parent::__construct($app);
        $this->db = $db;
        $this->flash = $flash;
    }

    public function show(): void
    {
        $this->app->render('auth/forgot_password', ['errors' => [], 'old' => ['email' => '']]);
    }

    public function reset(): void
    {
        $email = trim($this->input('email'));
        $password = $this->input('password');

        $errors = AuthValidator::email($email)
            + AuthValidator::newPassword($password, $this->input('password_confirmation'));

        $user = new User($this->db);
        if ($errors === [] && !$user->findByEmail($email)) {
            $errors['email'] = self::UNKNOWN_EMAIL;
        }

        if ($errors !== []) {
            $this->renderWithStatus('auth/forgot_password', ['errors' => $errors, 'old' => ['email' => $email]], 422);
            return;
        }

        $user->changePassword($password);

        $this->flash->succes('Mot de passe changé : connectez-vous avec le nouveau mot de passe.');
        $this->app->redirect('/login');
    }
}
