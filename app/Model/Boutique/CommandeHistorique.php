<?php

declare(strict_types=1);

namespace App\Model\Boutique;

use App\Model\BaseModel;

/** Un changement de statut d'une commande : quel statut, quand, par qui. */
class CommandeHistorique extends BaseModel
{
    protected static function tableName(): string
    {
        return 'commande_historique';
    }

    public function deCommande(int $commandeId): array
    {
        return $this->newQuery()
            ->select('commande_historique.*', 'user.email AS auteur_email')
            ->join('user', 'user.id = commande_historique.auteur_id')
            ->eq('commande_historique.commande_id', $commandeId)
            ->order('commande_historique.cree_le ASC, commande_historique.id ASC')
            ->findAll();
    }
}
