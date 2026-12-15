<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;

// Placé sur le groupe /api/v1 : chaque réponse annonce que la v1 sera retirée, et par quoi la remplacer
class DeprecationMiddleware
{
    public const RETRAIT = 'Wed, 30 Jun 2027 23:59:59 GMT';

    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        $this->app->response()
            ->header('Deprecation', 'true')
            ->header('Sunset', self::RETRAIT)
            ->header('Link', '</api/v2>; rel="successor-version"');
    }
}
