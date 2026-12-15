<?php

declare(strict_types=1);

namespace App\Controller\Api\V2;

use App\Controller\Api\CommandeApiController;
use App\Model\Boutique\Commande;

class CommandeControllerV2 extends CommandeApiController
{
    private const LIMITE_PAR_DEFAUT = 10;
    private const LIMITE_MAX = 100;

    // GET /api/v2/commandes?page=1&limite=10&statut=en_attente : {"data": [...], "meta": {...}}
    public function lister(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            return;
        }

        $statut = $this->query('statut');
        if ($statut !== '' && Commande::validerStatut($statut) !== []) {
            $this->erreurValidation(Commande::validerStatut($statut));
            return;
        }
        $page = max(1, (int) ($this->query('page') ?: 1));
        $limite = max(1, min(self::LIMITE_MAX, (int) ($this->query('limite') ?: self::LIMITE_PAR_DEFAUT)));

        $filtres = ['q' => '', 'statut' => $statut, 'du' => '', 'au' => '', 'retard' => '', 'tri' => 'id', 'ordre' => 'asc'];
        $proprietaire = $this->proprietaire($user);
        $modele = new Commande($this->db);
        $this->reponse->ok([
            'data' => array_map([$this, 'presenter'], $modele->lister($filtres, $proprietaire, ($page - 1) * $limite, $limite)),
            'meta' => ['page' => $page, 'limite' => $limite, 'total' => $modele->compter($filtres, $proprietaire)],
        ]);
    }

    protected function presenter(Commande $commande): array
    {
        return CommandePresenterV2::presenter($commande);
    }

    protected function adresse(int $id): string
    {
        return '/api/v2/commandes/' . $id;
    }

    protected function repondre(array $commande, int $code): void
    {
        $this->reponse->ok(['data' => $commande], $code);
    }

    protected function erreur(string $code, string $message, int $status): void
    {
        $this->reponse->erreurV2($code, $message, [], $status);
    }

    protected function erreurValidation(array $erreurs): void
    {
        $this->reponse->erreurV2('VALIDATION', 'Données invalides', $erreurs, 400);
    }
}
