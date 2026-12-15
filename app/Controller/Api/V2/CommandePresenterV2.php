<?php

declare(strict_types=1);

namespace App\Controller\Api\V2;

use App\Model\Boutique\Commande;

final class CommandePresenterV2
{
    public static function presenter(Commande $commande): array
    {
        return [
            'id' => (int) $commande->id,
            'client' => $commande->client_email,
            'montant' => ['valeur' => (int) $commande->total, 'devise' => 'MGA'],
            'statut' => $commande->statut,
            'adresse' => $commande->adresse,
            'date_commande' => $commande->cree_le,
        ];
    }
}
