<?php

declare(strict_types=1);

namespace App\Controller\Boutique;

use App\Controller\BaseController;
use App\Utils\Auth;
use flight\Engine;

class AccueilController extends BaseController
{
    private Auth $auth;

    public function __construct(Engine $app, Auth $auth)
    {
        parent::__construct($app);
        $this->auth = $auth;
    }

    /** GET / : page d'accueil (un visiteur non connecté est envoyé vers /login) */
    public function index(): void
    {
        $this->app->render('home', [
            'user' => $this->auth->user(),
        ]);
    }
}
