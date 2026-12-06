<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Auth;
use App\Utils\Config;
use flight\Engine;

/**
 * Pages réservées aux visiteurs non connectés (connexion, inscription…) :
 * un utilisateur déjà connecté est renvoyé vers l'accueil de la boutique.
 */
class GuestMiddleware
{
    private Engine $app;
    private Auth $auth;
    private Config $config;

    public function __construct(Engine $app, Auth $auth, Config $config)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->config = $config;
    }

    public function before(array $params): void
    {
        if (!$this->auth->check()) {
            return;
        }

        $this->app->response()->header('Location', $this->config->baseUrl());
        $this->app->halt(303);
    }
}
