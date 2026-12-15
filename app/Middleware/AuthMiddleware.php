<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Controller\Api\Reponse;
use App\Utils\Auth;
use App\Utils\AuthBasic;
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
        $request = $this->app->request();
        $identifiants = AuthBasic::identifiants($request);
        if ($identifiants !== null && strpos($request->url, '/api/') === 0) {
            $resultat = $this->auth->connecterPourLaRequete($identifiants[0], $identifiants[1], $request->ip);
            if ($resultat === Auth::RESULT_OK) {
                return;
            }
            if ($resultat === Auth::RESULT_BLOCKED) {
                $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
                $this->app->halt(429, Reponse::corpsErreur($request->url, 'TROP_DE_TENTATIVES', 'Trop de tentatives. Réessayez dans 15 minutes.'));
                return;
            }
        } elseif ($this->auth->check()) {
            return;
        }

        // Route d'API : réponse JSON 401, pas une redirection vers une page HTML
        if (strpos($request->url, '/api/') === 0) {
            $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
            $this->app->halt(401, Reponse::corpsErreur($this->app->request()->url, 'NON_CONNECTE', 'Connexion requise.'));
            return;
        }

        // redirect() ne stoppe pas la route : on envoie Location + halt
        $this->app->response()->header('Location', $this->config->baseUrl() . 'login');
        $this->app->halt(303);
    }
}
