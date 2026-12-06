<?php

declare(strict_types=1);

namespace App\Model\Boutique;

use App\Model\BaseModel;

/** Un produit dans une commande. Le prix est copié au moment de l'achat. */
class CommandeLigne extends BaseModel
{
    protected static function tableName(): string
    {
        return 'commande_ligne';
    }

    public function deCommande(int $commandeId): array
    {
        return $this->newQuery()
            ->select('commande_ligne.*', 'produit.nom')
            ->join('produit', 'produit.id = commande_ligne.produit_id', 'INNER')
            ->eq('commande_ligne.commande_id', $commandeId)
            ->order('commande_ligne.id ASC')
            ->findAll();
    }

    public function sousTotal(): int
    {
        return $this->prix_unitaire * $this->quantite;
    }
}
