<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Controller\Api\Reponse;
use App\Utils\Auth;
use flight\Engine;

/**
 * Protège les routes /admin/... et /api/admin/... (voir routes.php).
 * Le rôle est relu dans la base à chaque requête : cacher un lien ne suffit pas,
 * c'est ce contrôle qui empêche un client d'ouvrir une page admin en tapant l'adresse.
 */
class AdminMiddleware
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
        if ($user !== null && $user->isAdmin()) {
            return; // admin : on laisse passer
        }

        // API : réponse JSON 403
        if (strpos($this->app->request()->url, '/api/') === 0) {
            $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
            $this->app->halt(403, Reponse::corpsErreur($this->app->request()->url, 'INTERDIT', 'Accès réservé aux administrateurs.'));
            return;
        }

        // Page : « Accès refusé » (403)
        $this->app->response()->status(403);
        $this->app->render('errors/403', []);
        $this->app->halt(403, $this->app->response()->getBody());
    }
}
