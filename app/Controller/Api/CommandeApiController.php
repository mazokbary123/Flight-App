<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Controller\BaseController;
use App\Model\Auth\User;
use App\Model\Boutique\Commande;
use App\Model\Boutique\CommandeException;
use App\Utils\Auth;
use App\Utils\NotificationCommande;
use flight\database\SimplePdo;
use flight\Engine;

// Ce que la v1 et la v2 font pareil (droits, modèle, codes HTTP).
// Chaque version ne change que la forme du JSON : présentateur, enveloppe et format d'erreur.
abstract class CommandeApiController extends BaseController
{
    protected SimplePdo $db;
    protected Auth $auth;
    protected Reponse $reponse;
    private NotificationCommande $notification;

    public function __construct(Engine $app, SimplePdo $db, Auth $auth, Reponse $reponse, NotificationCommande $notification)
    {
        parent::__construct($app);
        $this->db = $db;
        $this->auth = $auth;
        $this->reponse = $reponse;
        $this->notification = $notification;
    }

    abstract protected function presenter(Commande $commande): array;

    abstract protected function adresse(int $id): string;

    // Une commande seule : la v1 l'envoie telle quelle, la v2 dans {"data": ...}
    abstract protected function repondre(array $commande, int $code): void;

    abstract protected function erreur(string $code, string $message, int $status): void;

    abstract protected function erreurValidation(array $erreurs): void;

    // GET /commandes/@id : la commande d'un autre client répond 404, comme sur la page
    public function lire(string $id): void
    {
        $commande = $this->trouver($id);
        if ($commande !== null) {
            $this->repondre($this->presenter($commande), 200);
        }
    }

    // POST /commandes : {"adresse": "...", "lignes": [{"produit_id": 1, "quantite": 2}]}
    public function creer(): void
    {
        $user = $this->auth->user();
        $donnees = $this->corpsJson();
        if ($user === null || $donnees === null) {
            $this->erreur('JSON_INVALIDE', 'Corps JSON invalide', 400);
            return;
        }

        $modele = new Commande($this->db);
        $erreurs = $modele->valider($donnees);
        if ($erreurs !== []) {
            $this->erreurValidation($erreurs);
            return;
        }

        $lignes = [];
        foreach ($donnees['lignes'] as $ligne) {
            $lignes[] = ['produit_id' => $ligne['produit_id'], 'quantite' => $ligne['quantite']];
        }
        try {
            $commande = $modele->creer($user->id, trim($donnees['adresse']), $lignes);
        } catch (CommandeException $exception) {
            $this->erreur('CONFLIT', $exception->getMessage(), 409);
            return;
        }

        $creee = new Commande($this->db);
        $creee->trouverPour($commande->id, $user);
        $this->app->response()->header('Location', $this->adresse($commande->id));
        $this->repondre($this->presenter($creee), 201);
    }

    // PUT /commandes/@id : {"statut": "expediee"}. Seul le statut se modifie, avec les règles du site :
    // l'admin suit les étapes, le client peut seulement annuler sa commande en attente.
    public function modifier(string $id): void
    {
        $user = $this->auth->user();
        $commande = $this->trouver($id);
        if ($user === null || $commande === null) {
            return;
        }

        $donnees = $this->corpsJson();
        if ($donnees === null) {
            $this->erreur('JSON_INVALIDE', 'Corps JSON invalide', 400);
            return;
        }
        $erreurs = Commande::validerStatut($donnees['statut'] ?? null);
        if ($erreurs !== []) {
            $this->erreurValidation($erreurs);
            return;
        }
        $statut = (string) $donnees['statut'];
        if (!$user->isAdmin() && !($statut === 'annulee' && $this->estProprietaire($commande, $user))) {
            $this->erreur('INTERDIT', 'Seul un administrateur peut changer ce statut', 403);
            return;
        }

        try {
            $commande->changerStatut($statut, $user->id);
        } catch (CommandeException $exception) {
            $this->erreur('CONFLIT', $exception->getMessage(), 409);
            return;
        }
        if ($user->isAdmin()) {
            $this->notification->statutChange($commande);
        }

        $modifiee = new Commande($this->db);
        $modifiee->trouverPour($commande->id, $user);
        $this->repondre($this->presenter($modifiee), 200);
    }

    // DELETE /commandes/@id : une commande n'est jamais effacée (historique), elle est annulée comme sur le site
    public function supprimer(string $id): void
    {
        $user = $this->auth->user();
        $commande = $this->trouver($id);
        if ($user === null || $commande === null) {
            return;
        }
        if (!$user->isAdmin() && !$this->estProprietaire($commande, $user)) {
            $this->erreur('INTERDIT', 'Seul un administrateur peut annuler cette commande', 403);
            return;
        }
        if (!$commande->peutEtreAnnuleePar($user)) {
            $this->erreur('CONFLIT', 'Cette commande ne peut plus être annulée', 409);
            return;
        }

        try {
            $commande->changerStatut('annulee', $user->id);
        } catch (CommandeException $exception) {
            $this->erreur('CONFLIT', $exception->getMessage(), 409);
            return;
        }
        $this->reponse->vide();
    }

    // ===================== OUTILS =====================

    // Client : seulement ses commandes ; admin et gestionnaire : toutes
    protected function proprietaire(User $user): ?int
    {
        return $user->voitToutesLesCommandes() ? null : $user->id;
    }

    // La commande, ou null après avoir répondu 404
    private function trouver(string $id): ?Commande
    {
        $user = $this->auth->user();
        $commande = new Commande($this->db);
        if ($user === null || !$commande->trouverPour((int) $id, $user)) {
            $this->erreur('INTROUVABLE', 'Commande introuvable', 404);
            return null;
        }

        return $commande;
    }

    private function corpsJson(): ?array
    {
        $donnees = json_decode($this->app->request()->getBody(), true);

        return is_array($donnees) ? $donnees : null;
    }

    private function estProprietaire(Commande $commande, User $user): bool
    {
        return (int) $commande->user_id === $user->id;
    }
}
