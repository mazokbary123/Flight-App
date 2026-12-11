<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Model\Auth\EnvoiFormulaire;
use App\Utils\Auth;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * Après une coupure, l'utilisateur renvoie le même formulaire avec la même clé (champ « _envoi »,
 * ajouté par public/js/formulaires.js). Si le premier envoi était bien arrivé, on ne le refait pas.
 */
class AntiDoublonMiddleware
{
    private Engine $app;
    private SimplePdo $db;
    private Auth $auth;
    private Flash $flash;

    public function __construct(Engine $app, SimplePdo $db, Auth $auth, Flash $flash)
    {
        $this->app = $app;
        $this->db = $db;
        $this->auth = $auth;
        $this->flash = $flash;
    }

    public function before(array $params): void
    {
        $user = $this->auth->user();
        $cle = $this->cle();
        if ($user === null || $cle === null) {
            return;
        }

        // La connexion est coupée en plein envoi : PHP termine quand même et note la clé
        ignore_user_abort(true);

        $retour = (new EnvoiFormulaire($this->db))->retourDe($user->id, $cle);
        if ($retour !== null) {
            $this->flash->succes('Cet envoi était déjà arrivé : il n\'a pas été enregistré une deuxième fois.');
            $this->app->response()->header('Location', $retour);
            $this->app->halt(303);
        }
    }

    public function after(array $params): void
    {
        $user = $this->auth->user();
        $cle = $this->cle();
        $reponse = $this->app->response();
        $retour = $reponse->getHeader('Location');
        // Redirection = action réussie. Un formulaire refusé (422) peut être corrigé et renvoyé.
        if ($user !== null && $cle !== null && $reponse->status() === 303 && $retour !== null) {
            (new EnvoiFormulaire($this->db))->enregistrer($user->id, $cle, $retour);
        }
    }

    private function cle(): ?string
    {
        $cle = $this->app->request()->data['_envoi'] ?? null;

        return $this->app->request()->method === 'POST' && is_string($cle) && preg_match('/^[0-9a-f]{32}$/', $cle) === 1
            ? $cle
            : null;
    }
}
