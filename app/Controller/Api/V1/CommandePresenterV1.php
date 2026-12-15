<?php

declare(strict_types=1);

namespace App\Controller\Api\V1;

use App\Model\Boutique\Commande;

final class CommandePresenterV1
{
    public static function presenter(Commande $commande): array
    {
        return $commande->getData();
    }
}
