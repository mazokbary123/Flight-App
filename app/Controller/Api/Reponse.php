<?php

declare(strict_types=1);

namespace App\Controller\Api;

use flight\Engine;

// Les réponses JSON de l'API, écrites à un seul endroit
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

    // « 2 » pour /api/v2/..., null hors d'une version
    public static function version(string $url): ?string
    {
        return preg_match('#^/api/v(\d+)(/|$)#', $url, $trouve) === 1 ? $trouve[1] : null;
    }

    // Corps d'erreur au format de la version demandée (pour les middlewares et les pages d'erreur)
    public static function corpsErreur(string $url, string $code, string $message): string
    {
        $erreur = strpos($url, '/api/v2/') === 0 ? ['code' => $code, 'message' => $message] : $message;

        return (string) json_encode(['erreur' => $erreur]);
    }

    public function ok(mixed $donnees, int $code = 200): void
    {
        $this->app->json($donnees, $code);
    }

    // 204 No Content : réussi, et aucun corps
    public function vide(): void
    {
        $this->app->response()->clearBody()->status(204);
    }

    public function erreur(string $message, int $code): void
    {
        $this->app->json(['erreur' => $message], $code);
    }

    // Format d'erreur de la v2 : {"erreur": {"code": "VALIDATION", "message": "...", "champs": {...}}}
    public function erreurV2(string $code, string $message, array $champs, int $status): void
    {
        $erreur = ['code' => $code, 'message' => $message];
        if ($champs !== []) {
            $erreur['champs'] = $champs;
        }
        $this->app->json(['erreur' => $erreur], $status);
    }

    // Format d'erreur de la v1 : un seul message, « champ : message » (la première erreur)
    public function erreurValidationV1(array $erreurs): void
    {
        $champ = (string) array_key_first($erreurs);
        $this->erreur($champ . ' : ' . $erreurs[$champ], 400);
    }
}
