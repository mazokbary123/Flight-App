<?php

declare(strict_types=1);

namespace App\Controller\Api\V1;

use App\Controller\Api\CommandeApiController;
use App\Model\Boutique\Commande;

class CommandeControllerV1 extends CommandeApiController
{
    // Pas de filtre : toutes les commandes visibles, de la plus ancienne à la plus récente
    private const TOUTES = ['q' => '', 'statut' => '', 'du' => '', 'au' => '', 'retard' => '', 'tri' => 'id', 'ordre' => 'asc'];

    // GET /api/v1/commandes : la liste, sans enveloppe : [ {...}, {...} ]
    public function lister(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            return;
        }

        $proprietaire = $this->proprietaire($user);
        $modele = new Commande($this->db);
        $commandes = $modele->lister(self::TOUTES, $proprietaire, 0, $modele->compter(self::TOUTES, $proprietaire));
        $this->reponse->ok(array_map([$this, 'presenter'], $commandes));
    }

    protected function presenter(Commande $commande): array
    {
        return CommandePresenterV1::presenter($commande);
    }

    protected function adresse(int $id): string
    {
        return '/api/v1/commandes/' . $id;
    }

    protected function repondre(array $commande, int $code): void
    {
        $this->reponse->ok($commande, $code);
    }

    protected function erreur(string $code, string $message, int $status): void
    {
        $this->reponse->erreur($message, $status);
    }

    protected function erreurValidation(array $erreurs): void
    {
        $this->reponse->erreurValidationV1($erreurs);
    }
}
