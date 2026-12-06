<?php

declare(strict_types=1);

namespace App\Controller\Auth;

use App\Controller\BaseController;
use App\Model\Auth\User;
use App\Utils\AuthValidator;
use flight\database\SimplePdo;
use flight\Engine;


class PasswordResetController extends BaseController
{
    public const UNKNOWN_EMAIL = 'Aucun compte n\'existe avec cette adresse.';

    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        parent::__construct($app);
        $this->db = $db;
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

        $this->app->redirect('/login');
    }
}
