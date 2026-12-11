<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

/**
 * Classe parente de tous les contrôleurs : petites fonctions utilisées partout.
 */
abstract class BaseController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /** Champ envoyé par un formulaire (POST). '' s'il est absent. */
    protected function input(string $key): string
    {
        $value = $this->app->request()->data[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    /** Plusieurs champs de formulaire d'un coup : ['nom' => ..., 'prix' => ...] */
    protected function inputs(array $keys): array
    {
        $values = [];
        foreach ($keys as $key) {
            $values[$key] = $this->input($key);
        }

        return $values;
    }

    /** Paramètre de l'adresse (GET), ex. ?q=robe. '' s'il est absent. */
    protected function query(string $key): string
    {
        $value = $this->app->request()->query[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    /** Plusieurs paramètres de l'adresse d'un coup. */
    protected function queries(array $keys): array
    {
        $values = [];
        foreach ($keys as $key) {
            $values[$key] = $this->query($key);
        }

        return $values;
    }

    /** Une date « du » ou « au » mal écrite (« 2026-13-45 », « abc ») est ignorée. */
    protected function sansDatesInvalides(array $filtres): array
    {
        foreach (['du', 'au'] as $cle) {
            $morceaux = explode('-', $filtres[$cle]);
            $valide = preg_match('/^\d{4}-\d{2}-\d{2}$/', $filtres[$cle]) === 1
                && checkdate((int) $morceaux[1], (int) $morceaux[2], (int) $morceaux[0]);
            if (!$valide) {
                $filtres[$cle] = '';
            }
        }

        return $filtres;
    }

    // ===================== PAGINATION =====================

    protected function nombreDePages(int $total, int $parPage): int
    {
        return max(1, (int) ceil($total / $parPage));
    }

    /** Numéro de page demandé (?page=3), ramené entre 1 et le nombre de pages. */
    protected function pageDemandee(int $nombreDePages): int
    {
        $page = max(1, (int) $this->query('page'));

        return min($page, $nombreDePages);
    }

    // ===================== AFFICHAGE =====================

    /** Affiche une vue avec un code HTTP (ex. 422 quand un formulaire contient des erreurs). */
    protected function renderWithStatus(string $view, array $data, int $status): void
    {
        $this->app->response()->status($status);
        $this->app->render($view, $data);
    }

    /** Page 404 : l'élément demandé n'existe pas (ou n'appartient pas à l'utilisateur). */
    protected function notFound(string $message): void
    {
        $this->renderWithStatus('errors/404', ['message' => $message], 404);
    }
}
