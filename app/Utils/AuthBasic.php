<?php

declare(strict_types=1);

namespace App\Utils;

use flight\net\Request;

// curl -u email:mot_de_passe envoie l'en-tête « Authorization: Basic ... » : la connexion se fait sans cookie
final class AuthBasic
{
    // [email, mot de passe], ou null si la requête n'en contient pas
    public static function identifiants(Request $request): ?array
    {
        $entete = $request->getHeader('Authorization');
        if (stripos($entete, 'Basic ') === 0) {
            $texte = base64_decode(substr($entete, 6), true);
            if (is_string($texte) && strpos($texte, ':') !== false) {
                return explode(':', $texte, 2);
            }
        }

        // Apache avec PHP en module : l'en-tête est déjà découpé par PHP
        $email = (string) Request::getVar('PHP_AUTH_USER');
        if ($email !== '') {
            return [$email, (string) Request::getVar('PHP_AUTH_PW')];
        }

        return null;
    }
}
