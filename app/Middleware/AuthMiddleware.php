<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Auth;
use App\Utils\Config;
use flight\Engine;

/**
 * Pages protégées : redirige vers /login si personne n'est connecté.
 * Le contrôle est fait côté serveur, pas seulement en masquant les liens.
 */
class AuthMiddleware
{
    /** @var Engine */
    private $app;

    /** @var Auth */
    private $auth;

    /** @var Config */
    private $config;

    public function __construct(Engine $app, Auth $auth, Config $config)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->config = $config;
    }

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): void
    {
        if ($this->auth->check()) {
            return;
        }

        // redirect() ne stoppe pas la route : on envoie Location + halt
        $this->app->response()->header('Location', $this->config->baseUrl() . 'login');
        $this->app->halt(303);
    }
}
