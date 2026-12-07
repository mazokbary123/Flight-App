<?php

/**
 * Toutes les adresses (routes) du site : adresse => [Contrôleur, fonction].
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\Auth\AccountController;
use App\Controller\Auth\LoginController;
use App\Controller\Auth\PasswordResetController;
use App\Controller\Auth\RegisterController;
use App\Controller\Auth\UtilisateurController;
use App\Controller\Boutique\AccueilController;
use App\Controller\Boutique\ProduitController;
use App\Controller\HomeController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    // Sans base de données : simple page d'accueil (pas de boutique possible)
    if (!DatabaseFactory::isEnabled($config)) {
        $router->get('/', [HomeController::class, 'index']);
        return;
    }

    // CsrfMiddleware vérifie le jeton de chaque formulaire envoyé (POST)
    $router->group('', function (Router $router) {

        // ---------- Visiteurs NON connectés ----------
        $router->group('', function (Router $router) {
            $router->get('/register', [RegisterController::class, 'show']);
            $router->post('/register', [RegisterController::class, 'store']);
            $router->get('/login', [LoginController::class, 'show']);
            $router->post('/login', [LoginController::class, 'store']);
            $router->get('/forgot-password', [PasswordResetController::class, 'show']);
            $router->post('/forgot-password', [PasswordResetController::class, 'reset']);
        }, [GuestMiddleware::class]);

        // ---------- Utilisateurs CONNECTÉS (client ou admin) ----------
        $router->group('', function (Router $router) {
            $router->get('/', [AccueilController::class, 'index']);
            $router->get('/account', [AccountController::class, 'index']);
            $router->post('/logout', [LoginController::class, 'logout']);

            // Produits
            $router->get('/produits', [ProduitController::class, 'catalogue']);
            $router->get('/produits/@id:[0-9]+', [ProduitController::class, 'fiche']);

            // ---------- ADMINISTRATEURS seulement ----------
            $router->group('/admin', function (Router $router) {
                // Produits (CRUD)
                $router->get('/produits', [ProduitController::class, 'adminListe']);
                $router->get('/produits/nouveau', [ProduitController::class, 'formulaireCreation']);
                $router->post('/produits', [ProduitController::class, 'creer']);
                $router->get('/produits/@id:[0-9]+/modifier', [ProduitController::class, 'formulaireModification']);
                $router->post('/produits/@id:[0-9]+', [ProduitController::class, 'modifier']);
                $router->post('/produits/@id:[0-9]+/supprimer', [ProduitController::class, 'supprimer']);

                // Autorisations (rôles)
                $router->get('/utilisateurs', [UtilisateurController::class, 'liste']);
                $router->post('/utilisateurs/@id:[0-9]+/role', [UtilisateurController::class, 'changerRole']);
            }, [AdminMiddleware::class]);

            // ---------- API JSON (mêmes protections que les pages) ----------
            $router->group('/api', function (Router $router) {
                $router->get('/produits', [ProduitController::class, 'apiListe']);
                $router->get('/produits/@id:[0-9]+', [ProduitController::class, 'apiFiche']);
            });
        }, [AuthMiddleware::class]);
    }, [CsrfMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
