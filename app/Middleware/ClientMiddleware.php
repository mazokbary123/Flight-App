<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Controller\Api\Reponse;
use App\Utils\Auth;
use flight\Engine;

/**
 * Protège le panier et les commandes : seul un client peut acheter.
 * L'admin et le gestionnaire reçoivent « Accès refusé » (403), même en tapant l'adresse.
 */
class ClientMiddleware
{
    private Engine $app;
    private Auth $auth;

    public function __construct(Engine $app, Auth $auth)
    {
        $this->app = $app;
        $this->auth = $auth;
    }

    public function before(array $params): void
    {
        $user = $this->auth->user();
        if ($user !== null && $user->isClient()) {
            return; // client : on laisse passer
        }

        if (Reponse::estApi($this->app->request()->url)) {
            $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
            $this->app->halt(403, Reponse::corpsErreur($this->app->request()->url, 'INTERDIT', 'Seul un client peut passer une commande.'));
            return;
        }

        $this->app->response()->status(403);
        $this->app->render('errors/403', ['message' => 'Le panier et les commandes sont réservés aux clients.']);
        $this->app->halt(403, $this->app->response()->getBody());
    }
}
