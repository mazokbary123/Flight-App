<?php

declare(strict_types=1);

namespace App\Model\Boutique;

use App\Model\BaseModel;
use App\Utils\Token;

class Produit extends BaseModel
{
    // Stock bas : de 1 à 5 exemplaires (0 = rupture)
    public const SEUIL_STOCK_BAS = 5;

    protected static function tableName(): string
    {
        return 'produit';
    }

    // ===================== LISTE =====================
    public function lister(array $filtres, int $debut, int $nombre): array
    {
        // Seules ces colonnes peuvent servir au tri (jamais un nom de colonne venu de l'URL)
        $colonnesTri = ['nom' => 'produit.nom', 'prix' => 'produit.prix', 'stock' => 'produit.stock', 'date' => 'produit.cree_le'];
        $colonne = $colonnesTri[$filtres['tri']] ?? 'produit.nom';
        $ordre = $filtres['ordre'] === 'desc' ? 'DESC' : 'ASC';

        // ORDER BY + LIMIT dans la base : on trie toute la liste, puis on ne lit que la page
        return $this->filtrer($filtres)
            ->order($colonne . ' ' . $ordre . ', produit.id ASC')
            ->limit($nombre)
            ->offset($debut)
            ->findAll();
    }

    /** Nombre total de produits qui correspondent aux filtres (pour la pagination). */
    public function compter(array $filtres): int
    {
        return $this->filtrer($filtres)->count();
    }

    public function nouveautes(int $nombre): array
    {
        return $this->avecCategorie()
            ->isNull('produit.supprime_le')
            ->gt('produit.stock', 0)
            ->order('produit.cree_le DESC, produit.id DESC')
            ->limit($nombre)
            ->findAll();
    }

    /** Autres produits en stock de la même catégorie (affichés sur la fiche). */
    public function similaires(int $nombre): array
    {
        return $this->newQuery()
            ->eq('categorie_id', $this->categorie_id)
            ->ne('id', $this->id)
            ->isNull('supprime_le')
            ->gt('stock', 0)
            ->orderByColumn('nom')
            ->limit($nombre)
            ->findAll();
    }

    // ===================== CRUD =====================

    /** Charge le produit n° $id avec le nom de sa catégorie. Renvoie false s'il n'existe pas ou s'il est supprimé. */
    public function trouver(int $id): bool
    {
        $this->select('produit.*', 'categorie.nom AS categorie_nom')
            ->join('categorie', 'categorie.id = produit.categorie_id', 'INNER')
            ->eq('produit.id', $id)
            ->isNull('produit.supprime_le')
            ->find();

        return $this->isHydrated();
    }

    /** Charge un produit supprimé (corbeille). */
    public function trouverSupprime(int $id): bool
    {
        $this->select('produit.*', 'categorie.nom AS categorie_nom')
            ->join('categorie', 'categorie.id = produit.categorie_id', 'INNER')
            ->eq('produit.id', $id)
            ->isNotNull('produit.supprime_le')
            ->find();

        return $this->isHydrated();
    }

    /** $donnees : nom, categorie_id, prix, stock, description (déjà vérifiées par BoutiqueValidator) */
    public function creer(array $donnees): void
    {
        $this->remplir($donnees);
        $this->cree_le = Token::now();
        $this->modifie_le = Token::now();
        $this->insert();
    }

    public function modifier(array $donnees): void
    {
        $this->remplir($donnees);
        $this->modifie_le = Token::now();
        $this->update();
    }

    // ===================== SUPPRESSION (besoin 7) =====================

    /** Suppression logique : le produit disparaît du catalogue mais reste en base. */
    public function supprimer(): void
    {
        $this->related(PanierLigne::class)->eq('produit_id', $this->id)->deleteAll();
        $this->newQuery()->execute(
            'UPDATE produit SET supprime_le = ? WHERE id = ?',
            [Token::now(), $this->id]
        );
        $this->supprime_le = Token::now();
    }

    /** Restauration depuis la corbeille. */
    public function restaurer(): void
    {
        $this->newQuery()->execute(
            'UPDATE produit SET supprime_le = NULL WHERE id = ?',
            [$this->id]
        );
        $this->supprime_le = null;
    }

    /** Suppression définitive : efface la ligne de la base. */
    public function supprimerDefinitivement(): void
    {
        $this->related(PanierLigne::class)->eq('produit_id', $this->id)->deleteAll();
        $this->delete();
    }

    /** Un produit déjà commandé ne se supprime pas définitivement : les anciennes commandes doivent rester lisibles. */
    public function estDejaCommande(): bool
    {
        return $this->related(CommandeLigne::class)->eq('produit_id', $this->id)->count() > 0;
    }

    /** Un autre produit non supprimé porte-t-il déjà ce nom ? */
    public function nomExiste(string $nom, int $saufId): bool
    {
        return $this->newQuery()->eq('nom', $nom)->ne('id', $saufId)->isNull('supprime_le')->count() > 0;
    }

    // ===================== CORBEILLE =====================

    public function listerCorbeille(int $debut, int $nombre): array
    {
        return $this->avecCategorie()
            ->isNotNull('produit.supprime_le')
            ->order('produit.supprime_le DESC, produit.id DESC')
            ->limit($nombre)
            ->offset($debut)
            ->findAll();
    }

    public function compterCorbeille(): int
    {
        return $this->newQuery()->isNotNull('supprime_le')->count();
    }

    // ===================== OUTILS =====================

    private function remplir(array $donnees): void
    {
        $this->nom = $donnees['nom'];
        $this->categorie_id = $donnees['categorie_id'];
        $this->prix = $donnees['prix'];
        $this->stock = $donnees['stock'];
        $this->description = $donnees['description'];
    }

    private function avecCategorie(): self
    {
        // Jointure : le nom de la catégorie arrive avec chaque produit (une seule requête)
        return $this->newQuery()
            ->select('produit.*', 'categorie.nom AS categorie_nom')
            ->join('categorie', 'categorie.id = produit.categorie_id', 'INNER');
    }

    private function filtrer(array $filtres): self
    {
        $requete = $this->avecCategorie();
        $requete->isNull('produit.supprime_le');
        if ($filtres['q'] !== '') {
            $requete->like('produit.nom', '%' . $filtres['q'] . '%');
        }
        if ($filtres['categorie'] !== '') {
            $requete->eq('produit.categorie_id', (int) $filtres['categorie']);
        }
        if ($filtres['dispo'] === '1') {
            $requete->gt('produit.stock', 0);
        } elseif ($filtres['dispo'] === 'bas') {
            $requete->gt('produit.stock', 0)->lte('produit.stock', self::SEUIL_STOCK_BAS);
        } elseif ($filtres['dispo'] === '0') {
            $requete->eq('produit.stock', 0);
        }

        return $requete;
    }
}
