<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\Auth\AccountController;
use App\Controller\Auth\LoginController;
use App\Controller\Auth\PasswordResetController;
use App\Controller\Auth\RegisterController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);

    // Posts demo + authentification nécessitent SimplePdo. Ignorés si la base est désactivée.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });

        // Besoin 1 — Authentification. CsrfMiddleware contrôle chaque POST.
        $router->group('', function (Router $router) {
            // Réservé aux visiteurs non connectés
            $router->group('', function (Router $router) {
                $router->get('/register', [RegisterController::class, 'show']);
                $router->post('/register', [RegisterController::class, 'store']);
                $router->get('/login', [LoginController::class, 'show']);
                $router->post('/login', [LoginController::class, 'store']);
                $router->get('/forgot-password', [PasswordResetController::class, 'show']);
                $router->post('/forgot-password', [PasswordResetController::class, 'reset']);
            }, [GuestMiddleware::class]);

            // Pages protégées
            $router->group('', function (Router $router) {
                $router->get('/account', [AccountController::class, 'index']);
                $router->post('/logout', [LoginController::class, 'logout']);
            }, [AuthMiddleware::class]);
        }, [CsrfMiddleware::class]);
    }
}, [SecurityHeadersMiddleware::class]);
