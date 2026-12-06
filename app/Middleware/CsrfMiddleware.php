<?php

declare(strict_types=1);

namespace App\Middleware;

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

        if (!$this->csrf->isValid($request->data[Csrf::FIELD] ?? null)) {
            $this->app->halt(403, 'Formulaire expiré ou invalide. Revenez en arrière, rechargez la page et réessayez.');
        }
    }
}
