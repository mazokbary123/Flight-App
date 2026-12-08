<?php

declare(strict_types=1);

namespace App\Model\Boutique;

use App\Model\BaseModel;


class PanierLigne extends BaseModel
{
    protected static function tableName(): string
    {
        return 'panier_ligne';
    }

    public function lignesDe(int $userId): array
    {
        return $this->newQuery()
            ->select('panier_ligne.*', 'produit.nom', 'produit.prix', 'produit.stock')
            ->join('produit', 'produit.id = panier_ligne.produit_id', 'INNER')
            ->eq('panier_ligne.user_id', $userId)
            ->order('produit.nom ASC')
            ->findAll();
    }

    public static function total(array $lignes): int
    {
        $total = 0;
        foreach ($lignes as $ligne) {
            $total += $ligne->prix * $ligne->quantite;
        }

        return $total;
    }


    public function quantiteDe(int $userId, int $produitId): int
    {
        $ligne = $this->newQuery()->eq('user_id', $userId)->eq('produit_id', $produitId)->find();

        return $ligne->isHydrated() ? (int) $ligne->quantite : 0;
    }


    public function definirQuantite(int $userId, int $produitId, int $quantite): void
    {
        $ligne = $this->newQuery()->eq('user_id', $userId)->eq('produit_id', $produitId)->find();
        if (!$ligne->isHydrated()) {
            $ligne = $this->newQuery();
            $ligne->user_id = $userId;
            $ligne->produit_id = $produitId;
            $ligne->quantite = $quantite;
            $ligne->insert();
            return;
        }

        $ligne->quantite = $quantite;
        $ligne->update();
    }

    public function retirer(int $userId, int $produitId): void
    {
        $this->newQuery()->eq('user_id', $userId)->eq('produit_id', $produitId)->deleteAll();
    }

    public function vider(int $userId): void
    {
        $this->newQuery()->eq('user_id', $userId)->deleteAll();
    }
}
