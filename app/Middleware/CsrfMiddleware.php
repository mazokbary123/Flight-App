<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Controller\Api\Reponse;
use App\Utils\AuthBasic;
use App\Utils\Csrf;
use flight\Engine;

/**
 * Vérifie le jeton CSRF sur toute requête qui modifie l'état (POST/PUT/PATCH/DELETE).
 */
class CsrfMiddleware
{
    private Engine $app;
    private Csrf $csrf;

    public function __construct(Engine $app, Csrf $csrf)
    {
        $this->app = $app;
        $this->csrf = $csrf;
    }

    public function before(array $params): void
    {
        $request = $this->app->request();
        if (in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        // API avec curl -u : pas de cookie, donc rien à protéger. Un autre site ne peut pas ajouter cet en-tête
        // à une requête envoyée par le navigateur de la victime.
        if (Reponse::estApi($request->url) && AuthBasic::identifiants($request) !== null) {
            return;
        }

        // Un formulaire envoie le jeton dans le champ « _csrf », un programme (curl, API) dans l'en-tête X-CSRF-Token
        $jeton = $request->data[Csrf::FIELD] ?? $request->getHeader('X-CSRF-Token');
        if ($this->csrf->isValid($jeton)) {
            return;
        }

        if (Reponse::estApi($request->url)) {
            $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
            $this->app->halt(403, Reponse::corpsErreur($request->url, 'CSRF', 'Jeton CSRF absent ou invalide (en-tête X-CSRF-Token)'));
            return;
        }
        $this->app->halt(403, 'Formulaire expiré ou invalide. Revenez en arrière, rechargez la page et réessayez.');
    }
}
