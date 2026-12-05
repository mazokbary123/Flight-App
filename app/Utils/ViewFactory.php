<?php

declare(strict_types=1);

namespace App\Utils;

use flight\template\View;

/**
 * Prépare le moteur de vues intégré à Flight (fichiers HTML + PHP dans app/views/).
 *
 * Variables disponibles dans toutes les vues :
 *   $e          fonction d'échappement : <?= $e($texte) ?>  (à utiliser pour TOUTE donnée affichée)
 *   $base_url   racine du site, toujours terminée par « / » : <?= $e($base_url) ?>login
 *   $csp_nonce  nonce des balises <style> / <script> en ligne
 *   $app_env    environnement (development, production…)
 * Ajoutées à chaque affichage par services.php : $csrf_token, $current_user.
 */
final class ViewFactory
{
    public static function configure(View $view, string $baseUrl, string $nonce, string $env): View
    {
        $view->extension = '.php';
        // Les données d'une vue ne « fuient » pas dans la suivante (ni dans les sous-vues)
        $view->preserveVars = false;
        $view->restrictToPath = true;

        $view->set([
            'e' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
            'base_url' => $baseUrl,
            'csp_nonce' => $nonce,
            'app_env' => $env,
        ]);

        return $view;
    }
}
