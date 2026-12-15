<?php

declare(strict_types=1);

namespace App\Controller\Api\V1;

use App\Controller\Api\Reponse;
use App\Controller\BaseController;
use App\Model\Auth\User;
use App\Model\Boutique\Commande;
use App\Model\Boutique\CommandeException;
use App\Utils\Auth;
use App\Utils\NotificationCommande;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * API v1 des commandes : les mêmes données que la page /commandes, en JSON.
 * Mêmes droits que la page : un client voit ses commandes, l'admin et le gestionnaire les voient toutes.
 */
class CommandeControllerV1 extends BaseController
{
    // Pas de filtre : toutes les commandes visibles, de la plus ancienne à la plus récente
    private const TOUTES = ['q' => '', 'statut' => '', 'du' => '', 'au' => '', 'retard' => '', 'tri' => 'id', 'ordre' => 'asc'];

    private SimplePdo $db;
    private Auth $auth;
    private Reponse $reponse;
    private NotificationCommande $notification;

    public function __construct(Engine $app, SimplePdo $db, Auth $auth, Reponse $reponse, NotificationCommande $notification)
    {
        parent::__construct($app);
        $this->db = $db;
        $this->auth = $auth;
        $this->reponse = $reponse;
        $this->notification = $notification;
    }

    /** GET /api/v1/commandes : la liste, sans enveloppe : [ {...}, {...} ] */
    public function lister(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            return;
        }

        $proprietaire = $user->voitToutesLesCommandes() ? null : $user->id;
        $modele = new Commande($this->db);
        $commandes = $modele->lister(self::TOUTES, $proprietaire, 0, $modele->compter(self::TOUTES, $proprietaire));

        $liste = [];
        foreach ($commandes as $commande) {
            $liste[] = $commande->getData();
        }
        $this->reponse->ok($liste);
    }

    /** GET /api/v1/commandes/@id : la commande d'un autre client répond 404, comme sur la page */
    public function lire(string $id): void
    {
        $user = $this->auth->user();
        $commande = new Commande($this->db);
        if ($user === null || !$commande->trouverPour((int) $id, $user)) {
            $this->reponse->erreur('Commande introuvable', 404);
            return;
        }

        $this->reponse->ok($commande->getData());
    }

    /** POST /api/v1/commandes : {"adresse": "...", "lignes": [{"produit_id": 1, "quantite": 2}]} */
    public function creer(): void
    {
        $user = $this->auth->user();
        $donnees = $this->corpsJson();
        if ($user === null || $donnees === null) {
            $this->reponse->erreur('Corps JSON invalide', 400);
            return;
        }

        $adresse = $donnees['adresse'] ?? null;
        $lignes = $this->lignesDe($donnees['lignes'] ?? null);
        if (!is_string($adresse) || trim($adresse) === '' || $lignes === null) {
            $this->reponse->erreur('adresse et lignes (produit_id, quantite) obligatoires', 400);
            return;
        }

        try {
            $commande = (new Commande($this->db))->creer($user->id, trim($adresse), $lignes);
        } catch (CommandeException $exception) {
            $this->reponse->erreur($exception->getMessage(), 409);
            return;
        }

        $creee = new Commande($this->db);
        $creee->trouverPour($commande->id, $user);
        $this->reponse->cree($creee->getData(), '/api/v1/commandes/' . $commande->id);
    }

    /**
     * PUT /api/v1/commandes/@id : {"statut": "expediee"}. Seul le statut se modifie, avec les mêmes règles que le site :
     * l'admin suit les étapes (en attente → expédiée → livrée), le client peut seulement annuler sa commande en attente.
     */
    public function modifier(string $id): void
    {
        $user = $this->auth->user();
        $commande = new Commande($this->db);
        if ($user === null || !$commande->trouverPour((int) $id, $user)) {
            $this->reponse->erreur('Commande introuvable', 404);
            return;
        }

        $donnees = $this->corpsJson();
        $statut = $donnees['statut'] ?? null;
        if ($donnees === null || !is_string($statut) || !isset(Commande::STATUTS[$statut])) {
            $this->reponse->erreur('statut : en_attente, expediee, livree ou annulee attendu', 400);
            return;
        }
        if (!$user->isAdmin() && !($statut === 'annulee' && $this->estProprietaire($commande, $user))) {
            $this->reponse->erreur('Seul un administrateur peut changer ce statut', 403);
            return;
        }

        try {
            $commande->changerStatut($statut, $user->id);
        } catch (CommandeException $exception) {
            $this->reponse->erreur($exception->getMessage(), 409);
            return;
        }
        if ($user->isAdmin()) {
            $this->notification->statutChange($commande);
        }

        $modifiee = new Commande($this->db);
        $modifiee->trouverPour($commande->id, $user);
        $this->reponse->ok($modifiee->getData());
    }

    /** DELETE /api/v1/commandes/@id : une commande n'est jamais effacée (historique) ; elle est annulée, comme sur le site. */
    public function supprimer(string $id): void
    {
        $user = $this->auth->user();
        $commande = new Commande($this->db);
        if ($user === null || !$commande->trouverPour((int) $id, $user)) {
            $this->reponse->erreur('Commande introuvable', 404);
            return;
        }
        if (!$user->isAdmin() && !$this->estProprietaire($commande, $user)) {
            $this->reponse->erreur('Seul un administrateur peut annuler cette commande', 403);
            return;
        }
        if (!$commande->peutEtreAnnuleePar($user)) {
            $this->reponse->erreur('Cette commande ne peut plus être annulée', 409);
            return;
        }

        try {
            $commande->changerStatut('annulee', $user->id);
        } catch (CommandeException $exception) {
            $this->reponse->erreur($exception->getMessage(), 409);
            return;
        }
        $this->reponse->vide();
    }

    // ===================== OUTILS =====================

    private function corpsJson(): ?array
    {
        $donnees = json_decode($this->app->request()->getBody(), true);

        return is_array($donnees) ? $donnees : null;
    }

    /** [['produit_id' => 1, 'quantite' => 2], ...], ou null si la liste est vide ou mal écrite */
    private function lignesDe(mixed $lignes): ?array
    {
        if (!is_array($lignes) || $lignes === []) {
            return null;
        }

        $resultat = [];
        foreach ($lignes as $ligne) {
            if (!is_array($ligne) || !is_int($ligne['produit_id'] ?? null) || !is_int($ligne['quantite'] ?? null) || $ligne['quantite'] < 1) {
                return null;
            }
            $resultat[] = ['produit_id' => $ligne['produit_id'], 'quantite' => $ligne['quantite']];
        }

        return $resultat;
    }

    private function estProprietaire(Commande $commande, User $user): bool
    {
        return (int) $commande->user_id === $user->id;
    }
}
