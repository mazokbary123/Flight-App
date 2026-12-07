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
