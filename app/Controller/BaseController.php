<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

/**
 * Outils communs aux contrôleurs : lecture typée des entrées et rendu
 * d'un formulaire en erreur. Pas de logique métier ici.
 */
abstract class BaseController
{
    /** @var Engine */
    protected $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /** Champ POST en chaîne ('' si absent ou non textuel). */
    protected function input(string $key): string
    {
        $value = $this->app->request()->data[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    /** Paramètre d'URL en chaîne ('' si absent ou non textuel). */
    protected function query(string $key): string
    {
        $value = $this->app->request()->query[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    /**
     * Ré-affiche un formulaire avec un code HTTP d'erreur (saisie conservée par $data).
     *
     * @param array<string, mixed> $data
     */
    protected function renderWithStatus(string $view, array $data, int $status): void
    {
        $this->app->response()->status($status);
        $this->app->render($view, $data);
    }
}
