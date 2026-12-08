<?php

declare(strict_types=1);

namespace App\Model\Boutique;

use App\Model\BaseModel;

class Categorie extends BaseModel
{
    protected static function tableName(): string
    {
        return 'categorie';
    }

    /** Toutes les catégories, pour les listes déroulantes : [id => nom] */
    public function lister(): array
    {
        $categories = [];
        foreach ($this->newQuery()->orderByColumn('nom')->findAll() as $categorie) {
            $categories[(int) $categorie->id] = $categorie->nom;
        }

        return $categories;
    }
}
