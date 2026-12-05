<?php

declare(strict_types=1);

namespace App\Controller\Auth;

use App\Controller\BaseController;
use App\Utils\Auth;
use flight\Engine;

/**
 * Espace connecté : GET /account (protégé par AuthMiddleware).
 */
class AccountController extends BaseController
{
    /** @var Auth */
    private $auth;

    public function __construct(Engine $app, Auth $auth)
    {
        parent::__construct($app);
        $this->auth = $auth;
    }

    public function index(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $this->app->render('account/index', ['user' => $user]);
    }
}
