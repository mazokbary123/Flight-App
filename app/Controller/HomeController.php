<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\Engine;

/**
 * Page d'accueil quand aucune base n'est configurée (voir routes.php).
 * Avec une base, « / » est la page d'accueil de la boutique (Boutique\AccueilController).
 */
class HomeController
{
    /** @var Engine */
    private $app;

    /** @var Config */
    private $config;

    public function __construct(Engine $app, Config $config)
    {
        $this->app = $app;
        $this->config = $config;
    }

    public function index(): void
    {
        $this->app->render('welcome', [
            'message' => 'You are gonna do great things!',
            'env' => $this->config->env(),
            'debug' => $this->config->isDebug(),
        ]);
    }
}
