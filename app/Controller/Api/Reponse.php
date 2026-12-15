<?php

declare(strict_types=1);

namespace App\Controller\Api;

use flight\Engine;

/** Les réponses JSON de l'API, écrites à un seul endroit. */
final class Reponse
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public static function estApi(string $url): bool
    {
        return $url === '/api' || strpos($url, '/api/') === 0;
    }

    public function ok(mixed $donnees, int $code = 200): void
    {
        $this->app->json($donnees, $code);
    }

    /** 201 Created, avec l'adresse de la nouvelle ressource dans l'en-tête Location */
    public function cree(mixed $donnees, string $adresse): void
    {
        $this->app->response()->header('Location', $adresse);
        $this->app->json($donnees, 201);
    }

    /** 204 No Content : réussi, et aucun corps */
    public function vide(): void
    {
        $this->app->response()->clearBody()->status(204);
    }

    public function erreur(string $message, int $code): void
    {
        $this->app->json(['erreur' => $message], $code);
    }

    /** Format d'erreur de la v1 : un seul message, « champ : message » (la première erreur) */
    public function erreurValidationV1(array $erreurs): void
    {
        $champ = (string) array_key_first($erreurs);
        $this->erreur($champ . ' : ' . $erreurs[$champ], 400);
    }
}
