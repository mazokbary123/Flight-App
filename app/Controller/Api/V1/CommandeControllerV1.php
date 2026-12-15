<?php

declare(strict_types=1);

namespace App\Controller\Api\V1;

use App\Controller\Api\Reponse;
use App\Controller\BaseController;
use App\Model\Boutique\Commande;
use App\Utils\Auth;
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

    public function __construct(Engine $app, SimplePdo $db, Auth $auth, Reponse $reponse)
    {
        parent::__construct($app);
        $this->db = $db;
        $this->auth = $auth;
        $this->reponse = $reponse;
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
}
