<?php

/**
 * Services + Dice DI wiring.
 *
 * Bootstrap (web) provides:
 *   @var \flight\Engine $app
 *   @var \App\Utils\Config      $config
 *   @var string                 $projectRoot
 *   @var string                 $ds
 *   @var string                 $nonce
 *
 * Runway 1.x also requires this file after loading config.php, with $config as
 * the raw array and no $app. Skip full wiring in that CLI context.
 */

use App\Controller\Api\Reponse;
use App\Utils\Auth;
use App\Utils\AuthCookie;
use App\Utils\Config;
use App\Utils\Csrf;
use App\Utils\DatabaseFactory;
use App\Utils\EmailSimule;
use App\Utils\Flash;
use App\Utils\Jwt;
use App\Utils\Traducteur;
use App\Utils\ViewFactory;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\debug\tracy\TracyExtensionLoader;
use flight\Engine;
use flight\net\Route;
use flight\Session;
use Tracy\Debugger;

// Runway loads config.php then services.php for config:get/set. No Engine yet.
if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

// ---------------------------------------------------------------------------
// Tracy
// ---------------------------------------------------------------------------
$logDir = $projectRoot . $ds . 'app' . $ds . 'log';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

if ($config->isDebug()) {
    Debugger::enable(Debugger::Development);
} else {
    Debugger::enable(Debugger::Production);
}
Debugger::$logDirectory = $logDir;
Debugger::$strictMode = true;

// Barre Tracy seulement en debug : l'extension coupe flight.handle_errors,
// ce qui cacherait la page errors/500 en production (besoin 10).
if ($config->isDebug() && Debugger::$showBar === true && PHP_SAPI !== 'cli' && class_exists(TracyExtensionLoader::class)) {
    new TracyExtensionLoader($app);
}

// ---------------------------------------------------------------------------
// Database (SimplePdo) — optional if driver is empty
// ---------------------------------------------------------------------------
$db = null;
if (DatabaseFactory::isEnabled($config)) {
    $db = DatabaseFactory::create($config);
    // Optional Flight::db() for ecosystem code; app layer should inject SimplePdo
    $app->map('db', function () use ($db) {
        return $db;
    });
}

// ---------------------------------------------------------------------------
// Vues : fichiers HTML + PHP dans app/views/ (moteur intégré à Flight)
// ---------------------------------------------------------------------------
$traducteur = new Traducteur($projectRoot . $ds . 'app' . $ds . 'lang');
$view = ViewFactory::configure($app->view(), $config->baseUrl(), $nonce, $config->env(), $traducteur);

// ---------------------------------------------------------------------------
// Session (flightphp/session)
// ---------------------------------------------------------------------------
$sessionOptions = [
    'prefix' => (string) $config->get('session.prefix', 'flight_sess_'),
    'auto_commit' => true,
];
$savePath = $config->get('session.save_path');
if ($savePath !== null && $savePath !== '') {
    $sessionOptions['save_path'] = (string) $savePath;
}
// Defer session start on CLI
if (PHP_SAPI === 'cli') {
    $sessionOptions['start_session'] = false;
} elseif (session_status() === PHP_SESSION_NONE) {
    // La session PHP ne garde que le jeton CSRF des formulaires (la connexion est un JWT).
    // PHP l'efface par défaut après 24 min d'inactivité : on l'aligne sur la durée du JWT
    // pour qu'un formulaire resté ouvert ne soit pas refusé (403) trop tôt.
    ini_set('session.gc_maxlifetime', (string) Auth::TTL);
    // Session cookie: not readable from JS, not sent on cross-site POSTs, HTTPS-only when served over HTTPS
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $app->request()->secure,
    ]);
}
$session = new Session($sessionOptions);

// ---------------------------------------------------------------------------
// Authentification (besoin 1)
//   - jeton CSRF des formulaires : session PHP
//   - utilisateur connecté : JWT signé avec JWT_SECRET, dans le cookie « auth_token »
// ---------------------------------------------------------------------------
$csrf = new Csrf($session);
// Besoin 10 : message de succès / d'erreur affiché une fois sur la page suivante
$flash = new Flash($session);
$auth = null;
if ($db instanceof SimplePdo) {
    $jwt = new Jwt((string) $config->get('app.jwt_secret', ''));
    $authCookie = new AuthCookie($app->request()->cookies, $app->request()->secure);
    $auth = new Auth($db, $jwt, $authCookie, $csrf);
}

// $app->render('auth/login', $data) affiche app/views/auth/login.php.
// Variables ajoutées à chaque affichage (utilisées par layout/header.php) :
// jeton CSRF, utilisateur connecté, sa langue et messages de retour (besoin 10).
$app->map('render', function (string $template, array $data = []) use ($app, $view, $csrf, $auth, $flash, $traducteur) {
    $utilisateur = $auth instanceof Auth ? $auth->user() : null;
    $traducteur->choisir($utilisateur === null ? 'fr' : $utilisateur->preferences()->langue);
    // formulaires.js suit la redirection puis ouvre vraiment la page : le message attend cette 2e fois
    $suiviParLeScript = $app->request()->method === 'GET' && $app->request()->getHeader('X-Envoi') === 'js';
    $view->set([
        'csrf_token' => $csrf->token(),
        'current_user' => $utilisateur,
        'langue' => $traducteur->langue(),
        'messages_flash' => $suiviParLeScript ? [] : $flash->lire(),
    ]);
    $app->response()->write($view->fetch($template, $data));
});

// Erreur inattendue (mode production) : page simple « Une erreur est survenue ».
// Le détail technique va dans app/log/, jamais à l'écran (en mode debug, Tracy l'affiche au développeur).
$app->map('error', function (Throwable $erreur) use ($app) {
    Debugger::log($erreur, Debugger::EXCEPTION);
    $app->response()->clearBody()->status(500);
    if (Reponse::estApi($app->request()->url)) {
        $app->response()->header('Content-Type', 'application/json')->write(Reponse::corpsErreur($app->request()->url, 'INTERNE', 'Erreur interne'));
        $app->response()->send();
        return;
    }
    try {
        $app->render('errors/500', []);
    } catch (Throwable $autre) {
        // Si même la page d'erreur échoue (ex. base inaccessible) : texte minimal, sans détail technique
        $app->response()->clearBody()->write('<h1>Une erreur est survenue</h1><p>Réessayez dans quelques instants.</p>');
    }
    $app->response()->send();
});

// URL inconnue : vraie page 404 avec le menu et un lien de retour (au lieu du texte brut de Flight)
// Sous /api, la réponse est en JSON (un programme la lit, pas une personne)
$app->map('notFound', function () use ($app) {
    $app->response()->clearBody()->status(404);
    $version = Reponse::version($app->request()->url);
    if ($version !== null) {
        $app->response()->header('X-API-Version', $version);
    }
    if (Reponse::estApi($app->request()->url)) {
        $app->response()->header('Content-Type', 'application/json')->write(Reponse::corpsErreur($app->request()->url, 'INTROUVABLE', 'Route introuvable'));
    } else {
        $app->render('errors/404', ['message' => 'Cette page n\'existe pas.']);
    }
    $app->response()->send();
});

// Bonne adresse mais mauvais verbe (ex. PATCH) : 405, avec la liste des verbes acceptés
$app->map('methodNotFound', function (Route $route) use ($app) {
    if (!Reponse::estApi($app->request()->url)) {
        $app->_methodNotFound($route);
        return;
    }
    $app->response()->clearBody()->status(405);
    $app->response()->header('Allow', implode(', ', $route->methods))->header('Content-Type', 'application/json')
        ->write(Reponse::corpsErreur($app->request()->url, 'VERBE', 'Verbe non autorisé sur cette route'));
    $app->response()->send();
});

// ---------------------------------------------------------------------------
// Dice + Engine substitutions (required — see Flight DI docs)
// ---------------------------------------------------------------------------
$container = new Dice();

// Critical: reuse the same Engine instance; do not construct a new one
$substitutions = [
    Engine::class => $app,
    Config::class => $config,
    Session::class => $session,
    Csrf::class => $csrf,
    Flash::class => $flash,
    // E-mails simulés : écrits dans app/log/emails.log (non versionné)
    EmailSimule::class => new EmailSimule(
        $logDir . $ds . 'emails.log',
        (string) $config->get('app.public_url', 'http://localhost:8000/')
    ),
];

if ($db instanceof SimplePdo) {
    $substitutions[SimplePdo::class] = $db;
}
if ($auth instanceof Auth) {
    $substitutions[Auth::class] = $auth;
}

$container = $container->addRule('*', [
    'substitutions' => $substitutions,
]);

// Shared rules for classes resolved by name (belt + suspenders)
$container = $container->addRule(Config::class, ['shared' => true]);
$container = $container->addRule(Session::class, ['shared' => true]);
if ($db instanceof SimplePdo) {
    $container = $container->addRule(SimplePdo::class, ['shared' => true]);
}

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});

// Helper for non-route code: $app->make(SomeClass::class)
$app->map('make', function ($class, $params = []) use ($container) {
    return $container->create($class, $params);
});
