<?php

declare(strict_types=1);

namespace App\Utils;

use App\Model\Auth\User;

/**
 * Validation serveur des champs d'authentification.
 * Retourne un tableau champ => message (vide si tout est valide).
 */
final class AuthValidator
{
    public const PASSWORD_MIN = 8;
    /** bcrypt ignore tout ce qui dépasse 72 octets */
    public const PASSWORD_MAX = 72;

    /**
     * @return array<string, string>
     */
    public static function email(string $email): array
    {
        if (trim($email) === '') {
            return ['email' => "L'adresse e-mail est obligatoire."];
        }
        if (!User::isValidEmail($email) || strlen($email) > 254) {
            return ['email' => "L'adresse e-mail n'est pas valide."];
        }

        return [];
    }

    /**
     * Nom affiché : facultatif, 100 caractères au plus.
     *
     * @return array<string, string>
     */
    public static function nom(string $nom): array
    {
        if (mb_strlen(trim($nom)) > 100) {
            return ['nom' => 'Le nom ne doit pas dépasser 100 caractères.'];
        }

        return [];
    }

    /**
     * @return array<string, string>
     */
    public static function newPassword(string $password, string $confirmation): array
    {
        if (strlen($password) < self::PASSWORD_MIN) {
            return ['password' => sprintf('Le mot de passe doit contenir au moins %d caractères.', self::PASSWORD_MIN)];
        }
        if (strlen($password) > self::PASSWORD_MAX) {
            return ['password' => sprintf('Le mot de passe ne doit pas dépasser %d caractères.', self::PASSWORD_MAX)];
        }
        if (!hash_equals($password, $confirmation)) {
            return ['password_confirmation' => 'Les deux mots de passe ne correspondent pas.'];
        }

        return [];
    }
}
