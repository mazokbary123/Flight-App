<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Controller\Api\Reponse;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\Flash;
use flight\Engine;

/** Passer une commande demande une adresse e-mail vérifiée : sinon, renvoi vers « Mon compte ». */
class EmailVerifieMiddleware
{
    private Engine $app;
    private Auth $auth;
    private Config $config;
    private Flash $flash;

    public function __construct(Engine $app, Auth $auth, Config $config, Flash $flash)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->config = $config;
        $this->flash = $flash;
    }

    public function before(array $params): void
    {
        $user = $this->auth->user();
        if ($user !== null && $user->emailVerifie()) {
            return;
        }

        if (Reponse::estApi($this->app->request()->url)) {
            $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
            $this->app->halt(403, Reponse::corpsErreur($this->app->request()->url, 'EMAIL_NON_VERIFIE', 'Vérifiez votre adresse e-mail avant de passer une commande.'));
            return;
        }

        $this->flash->erreur('Vérifiez votre adresse e-mail avant de passer une commande.');
        $this->app->response()->header('Location', $this->config->baseUrl() . 'account');
        $this->app->halt(303);
    }
}
