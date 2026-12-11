<?php

declare(strict_types=1);

namespace App\Utils;

use flight\template\View;

/**
 * Prépare le moteur de vues intégré à Flight (fichiers HTML + PHP dans app/views/).
 *
 * Variables disponibles dans toutes les vues :
 *   $e          fonction d'échappement : <?= $e($texte) ?>  (à utiliser pour TOUTE donnée affichée)
 *   $url        lien interne avec paramètres : $url('produits', ['page' => 2])
 *   $prix       montant en Ariary : $prix(25000) → « 25 000 Ar »
 *   $date       date lisible : « 06/12/2026 10:00 »
 *   $base_url   racine du site, toujours terminée par « / » : <?= $e($base_url) ?>login
 *   $csp_nonce  nonce des balises <style> / <script> en ligne
 *   $app_env    environnement (development, production…)
 *   $t          texte dans la langue choisie : <?= $e($t('Panier')) ?>
 *   $langue     code de la langue (fr, mg ou en)
 * Ajoutées à chaque affichage par services.php : $csrf_token, $current_user.
 */
final class ViewFactory
{
    public static function configure(View $view, string $baseUrl, string $nonce, string $env, Traducteur $traducteur): View
    {
        $view->extension = '.php';
        // Les données d'une vue ne « fuient » pas dans la suivante (ni dans les sous-vues)
        $view->preserveVars = false;
        $view->restrictToPath = true;

        $view->set([
            'e' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
            // $url('produits', ['q' => 'robe', 'page' => 2]) → /produits?q=robe&page=2  (les valeurs vides sont ignorées)
            'url' => static function (string $path, array $query = []) use ($baseUrl): string {
                $query = array_filter($query, static function ($valeur): bool {
                    return $valeur !== '' && $valeur !== null;
                });
                $queryString = http_build_query($query);

                return $baseUrl . ltrim($path, '/') . ($queryString === '' ? '' : '?' . $queryString);
            },
            // $prix(25000) → « 25 000 Ar »
            'prix' => static function ($montant): string {
                return number_format((int) $montant, 0, ',', ' ') . ' Ar';
            },
            // $date('2026-12-06 10:00:00') → « 06/12/2026 10:00 »
            'date' => static function ($valeur): string {
                $time = strtotime((string) $valeur);

                return $time === false ? '' : date('d/m/Y H:i', $time);
            },
            'base_url' => $baseUrl,
            'csp_nonce' => $nonce,
            'app_env' => $env,
            't' => [$traducteur, 'traduire'],
            'langue' => $traducteur->langue(),
        ]);

        return $view;
    }
}
