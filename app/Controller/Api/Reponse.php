<?php

declare(strict_types=1);

namespace App\Controller\Api;

use flight\Engine;

/** Les réponses JSON de l'API, écrites à un seul endroit. */
final class Reponse
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public static function estApi(string $url): bool
    {
        return $url === '/api' || strpos($url, '/api/') === 0;
    }

    public function ok(mixed $donnees, int $code = 200): void
    {
        $this->app->json($donnees, $code);
    }

    public function erreur(string $message, int $code): void
    {
        $this->app->json(['erreur' => $message], $code);
    }
}
