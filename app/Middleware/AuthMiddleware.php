<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Controller\Api\Reponse;
use App\Utils\Auth;
use App\Utils\Config;
use flight\Engine;

/**
 * Pages protégées : redirige vers /login si personne n'est connecté.
 * Le contrôle est fait côté serveur, pas seulement en masquant les liens.
 */
class AuthMiddleware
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
        if ($this->auth->check()) {
            return;
        }

        // Route d'API : réponse JSON 401, pas une redirection vers une page HTML
        if (strpos($this->app->request()->url, '/api/') === 0) {
            $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
            $this->app->halt(401, Reponse::corpsErreur($this->app->request()->url, 'NON_CONNECTE', 'Connexion requise.'));
            return;
        }

        // redirect() ne stoppe pas la route : on envoie Location + halt
        $this->app->response()->header('Location', $this->config->baseUrl() . 'login');
        $this->app->halt(303);
    }
}
