<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Vérification des formulaires de la boutique, côté serveur.
 * Chaque fonction renvoie les erreurs : [nom du champ => message]. Tableau vide = tout est bon.
 */
final class BoutiqueValidator
{
    public static function verifierProduit(array $saisie, array $categories): array
    {
        $erreurs = [];

        $nom = trim($saisie['nom']);
        if ($nom === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) > 100) {
            $erreurs['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        $categorieId = self::entier($saisie['categorie_id']);
        if ($categorieId === null || !isset($categories[$categorieId])) {
            $erreurs['categorie_id'] = 'Choisissez une catégorie dans la liste.';
        }

        $prix = self::entier($saisie['prix']);
        if ($prix === null || $prix < 1) {
            $erreurs['prix'] = 'Le prix doit être un nombre entier d\'Ariary, au moins 1 (sans espace ni virgule).';
        }

        $stock = self::entier($saisie['stock']);
        if ($stock === null || $stock > 100000) {
            $erreurs['stock'] = 'Le stock doit être un nombre entier entre 0 et 100000.';
        }

        if (mb_strlen(trim($saisie['description'])) > 1000) {
            $erreurs['description'] = 'La description ne doit pas dépasser 1000 caractères.';
        }

        return $erreurs;
    }

    /** $disponible : combien on peut encore en ajouter. */
    public static function verifierQuantite(string $saisie, int $disponible): array
    {
        if ($disponible < 1) {
            return ['quantite' => 'Plus de stock disponible pour ce produit.'];
        }

        $quantite = self::entier($saisie);
        if ($quantite === null || $quantite < 1 || $quantite > $disponible) {
            return ['quantite' => 'La quantité doit être un nombre entier entre 1 et ' . $disponible . '.'];
        }

        return [];
    }

    public static function verifierAdresse(string $adresse): array
    {
        $longueur = mb_strlen(trim($adresse));
        if ($longueur < 10) {
            return ['adresse' => 'Indiquez une adresse de livraison complète (au moins 10 caractères).'];
        }
        if ($longueur > 255) {
            return ['adresse' => 'L\'adresse ne doit pas dépasser 255 caractères.'];
        }

        return [];
    }

    /** Nombre entier positif écrit avec des chiffres seulement, sinon null (refuse « 12,5 », « -4 », « abc »). */
    public static function entier(string $saisie): ?int
    {
        $saisie = trim($saisie);
        if ($saisie === '' || !ctype_digit($saisie) || strlen($saisie) > 9) {
            return null;
        }

        return (int) $saisie;
    }
}
