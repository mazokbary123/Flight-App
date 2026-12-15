<?php

/**
 * Toutes les adresses (routes) du site : adresse => [Contrôleur, fonction].
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\Api\V1\CommandeControllerV1;
use App\Controller\Api\V2\CommandeControllerV2;
use App\Controller\Api\VersionsController;
use App\Controller\Auth\AccountController;
use App\Controller\Auth\LoginController;
use App\Controller\Auth\PasswordResetController;
use App\Controller\Auth\RegisterController;
use App\Controller\Auth\UtilisateurController;
use App\Controller\Auth\VerificationEmailController;
use App\Controller\Boutique\AccueilController;
use App\Controller\Boutique\CommandeController;
use App\Controller\Boutique\JournalController;
use App\Controller\Boutique\PanierController;
use App\Controller\Boutique\ProduitController;
use App\Controller\Boutique\TableauBordController;
use App\Controller\HomeController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AntiDoublonMiddleware;
use App\Middleware\ApiVersionMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ClientMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\DeprecationMiddleware;
use App\Middleware\EmailVerifieMiddleware;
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
            $router->post('/forgot-password', [PasswordResetController::class, 'demander']);
            $router->get('/reset-password', [PasswordResetController::class, 'formulaire']);
            $router->post('/reset-password', [PasswordResetController::class, 'reinitialiser']);
        }, [GuestMiddleware::class]);

        // API : liste des versions (sans connexion)
        $router->get('/api', [VersionsController::class, 'lister']);

        // Lien reçu par e-mail : marche connecté ou non
        $router->get('/verifier-email', [VerificationEmailController::class, 'verifier']);

        // ---------- Utilisateurs CONNECTÉS (client, gestionnaire ou admin) ----------
        $router->group('', function (Router $router) {
            $router->get('/', [AccueilController::class, 'index']);
            $router->get('/account', [AccountController::class, 'index']);
            $router->post('/account/profil', [AccountController::class, 'modifierProfil']);
            $router->post('/account/mot-de-passe', [AccountController::class, 'modifierMotDePasse']);
            $router->post('/account/preferences', [AccountController::class, 'modifierPreferences']);
            $router->post('/account/renvoyer-lien', [VerificationEmailController::class, 'renvoyer']);
            $router->post('/logout', [LoginController::class, 'logout']);

            // Produits
            $router->get('/produits', [ProduitController::class, 'catalogue']);
            $router->get('/produits/@id:[0-9]+', [ProduitController::class, 'fiche']);

            // Commandes : le client voit les siennes, le gestionnaire et l'admin voient toutes les commandes
            $router->get('/commandes', [CommandeController::class, 'mesCommandes']);
            $router->get('/commandes/@id:[0-9]+', [CommandeController::class, 'detail']);

            // ---------- CLIENTS seulement : panier et achat ----------
            $router->group('', function (Router $router) {
                $router->post('/produits/@id:[0-9]+/panier', [ProduitController::class, 'ajouterAuPanier']);

                // Panier
                $router->get('/panier', [PanierController::class, 'afficher']);
                $router->post('/panier/@id:[0-9]+', [PanierController::class, 'modifierQuantite']);
                $router->post('/panier/@id:[0-9]+/retirer', [PanierController::class, 'retirer']);

                // Passer une commande : adresse e-mail vérifiée obligatoire
                $router->group('', function (Router $router) {
                    $router->get('/commande', [CommandeController::class, 'formulaire']);
                    $router->post('/commande', [CommandeController::class, 'valider']);
                }, [EmailVerifieMiddleware::class]);

                $router->post('/commandes/@id:[0-9]+/annuler', [CommandeController::class, 'annuler']);
            }, [ClientMiddleware::class]);

            // ---------- ADMINISTRATEURS seulement ----------
            $router->group('/admin', function (Router $router) {
                // Tableau de bord (besoin 8)
                $router->get('/tableau-de-bord', [TableauBordController::class, 'index']);

                // Produits (CRUD)
                $router->get('/produits', [ProduitController::class, 'adminListe']);
                $router->get('/produits/nouveau', [ProduitController::class, 'formulaireCreation']);
                $router->post('/produits', [ProduitController::class, 'creer']);
                $router->get('/produits/@id:[0-9]+/modifier', [ProduitController::class, 'formulaireModification']);
                $router->post('/produits/@id:[0-9]+', [ProduitController::class, 'modifier']);
                $router->post('/produits/@id:[0-9]+/supprimer', [ProduitController::class, 'supprimer']);

                // Corbeille (besoin 7)
                $router->get('/corbeille', [ProduitController::class, 'corbeille']);
                $router->post('/produits/@id:[0-9]+/restaurer', [ProduitController::class, 'restaurer']);
                $router->post('/produits/@id:[0-9]+/supprimer-definitivement', [ProduitController::class, 'supprimerDefinitivement']);

                // Commandes
                $router->get('/commandes', [CommandeController::class, 'adminListe']);
                $router->post('/commandes/@id:[0-9]+/statut', [CommandeController::class, 'changerStatut']);

                // Autorisations (rôles)
                $router->get('/utilisateurs', [UtilisateurController::class, 'liste']);
                $router->post('/utilisateurs/@id:[0-9]+/role', [UtilisateurController::class, 'changerRole']);

                // Journal des actions sensibles
                $router->get('/journal', [JournalController::class, 'liste']);
            }, [AdminMiddleware::class]);

            // ---------- API JSON (mêmes protections que les pages) ----------
            $router->group('/api', function (Router $router) {
                $router->get('/produits', [ProduitController::class, 'apiListe']);
                $router->get('/produits/@id:[0-9]+', [ProduitController::class, 'apiFiche']);
                $router->get('/commandes', [CommandeController::class, 'apiMesCommandes']);
                $router->get('/commandes/@id:[0-9]+', [CommandeController::class, 'apiDetail']);
                $router->group('/admin', function (Router $router) {
                    $router->get('/commandes', [CommandeController::class, 'apiToutes']);
                }, [AdminMiddleware::class]);

                // TP webservices : API versionnée
                $router->group('/v1', function (Router $router) {
                    $router->get('/commandes', [CommandeControllerV1::class, 'lister']);
                    $router->get('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'lire']);
                    $router->post('/commandes', [CommandeControllerV1::class, 'creer'])
                        ->addMiddleware([ClientMiddleware::class, EmailVerifieMiddleware::class]);
                    $router->put('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'modifier']);
                    $router->delete('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'supprimer']);
                }, [DeprecationMiddleware::class]);
                $router->group('/v2', function (Router $router) {
                    $router->get('/commandes', [CommandeControllerV2::class, 'lister']);
                    $router->get('/commandes/@id:[0-9]+', [CommandeControllerV2::class, 'lire']);
                    $router->post('/commandes', [CommandeControllerV2::class, 'creer'])
                        ->addMiddleware([ClientMiddleware::class, EmailVerifieMiddleware::class]);
                    $router->put('/commandes/@id:[0-9]+', [CommandeControllerV2::class, 'modifier']);
                    $router->delete('/commandes/@id:[0-9]+', [CommandeControllerV2::class, 'supprimer']);
                });
            });
        }, [AuthMiddleware::class, AntiDoublonMiddleware::class]);
    }, [CsrfMiddleware::class]);
}, [SecurityHeadersMiddleware::class, ApiVersionMiddleware::class]);
