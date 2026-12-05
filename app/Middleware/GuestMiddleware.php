<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Auth;
use App\Utils\Config;
use flight\Engine;

/**
 * Pages réservées aux visiteurs non connectés (connexion, inscription…) :
 * un utilisateur déjà connecté est renvoyé vers son compte.
 */
class GuestMiddleware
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
        if (!$this->auth->check()) {
            return;
        }

        $this->app->response()->header('Location', $this->config->baseUrl() . 'account');
        $this->app->halt(303);
    }
}
