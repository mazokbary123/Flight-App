<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Middleware\DeprecationMiddleware;
use flight\Engine;

class VersionsController
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    // GET /api : les versions disponibles et leur état (sans connexion : aucune donnée de la boutique)
    public function lister(): void
    {
        $this->app->json(['versions' => [
            ['version' => 'v1', 'adresse' => '/api/v1', 'etat' => 'dépréciée', 'retrait' => DeprecationMiddleware::RETRAIT],
            ['version' => 'v2', 'adresse' => '/api/v2', 'etat' => 'stable'],
        ]]);
    }
}
