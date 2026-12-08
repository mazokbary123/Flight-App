<?php

declare(strict_types=1);

namespace App\Controller\Auth;

use App\Controller\BaseController;
use App\Utils\Auth;
use App\Utils\Flash;
use flight\Engine;


class LoginController extends BaseController
{

    public const INVALID_CREDENTIALS = 'Adresse e-mail ou mot de passe incorrect.';
    public const TOO_MANY_ATTEMPTS = 'Trop de tentatives échouées. Réessayez dans 15 minutes.';
    public const MISSING_FIELDS = 'Renseignez votre adresse e-mail et votre mot de passe.';

    private Auth $auth;
    private Flash $flash;

    public function __construct(Engine $app, Auth $auth, Flash $flash)
    {
        parent::__construct($app);
        $this->auth = $auth;
        $this->flash = $flash;
    }

    public function show(): void
    {
        $this->app->render('auth/login', ['error' => null, 'old' => ['email' => '']]);
    }

    public function store(): void
    {
        $email = trim($this->input('email'));
        $password = $this->input('password');

        if ($email === '' || $password === '') {
            $this->fail($email, self::MISSING_FIELDS, 422);
            return;
        }

        switch ($this->auth->attempt($email, $password, $this->app->request()->ip)) {
            case Auth::RESULT_OK:
                $this->flash->succes('Vous êtes connecté.');
                $this->app->redirect('/');
                return;
            case Auth::RESULT_BLOCKED:
                $this->fail($email, self::TOO_MANY_ATTEMPTS, 429);
                return;
            default:
                $this->fail($email, self::INVALID_CREDENTIALS, 401);
        }
    }

    public function logout(): void
    {
        $this->auth->logout();
        $this->flash->succes('Vous êtes déconnecté.');
        $this->app->redirect('/login');
    }

    private function fail(string $email, string $error, int $status): void
    {
        $this->renderWithStatus('auth/login', ['error' => $error, 'old' => ['email' => $email]], $status);
    }
}
