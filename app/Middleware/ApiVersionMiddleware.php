<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Controller\Api\Reponse;
use flight\Engine;

// En-tête X-API-Version sur chaque réponse d'une adresse /api/v1/... ou /api/v2/...
class ApiVersionMiddleware
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        $version = Reponse::version($this->app->request()->url);
        if ($version !== null) {
            $this->app->response()->header('X-API-Version', $version);
        }
    }
}
