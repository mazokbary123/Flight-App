<?php

declare(strict_types=1);

namespace App\Model\Auth;

use App\Model\BaseModel;
use App\Utils\Token;

class User extends BaseModel
{
    /**
     * Hash bcrypt réel utilisé quand l'e-mail est inconnu : la vérification
     * prend le même temps et ne révèle pas si le compte existe.
     */
    private const DUMMY_HASH = '$2y$10$crt072QbvLvfnShkmnoVTOcfOly7btlJ3FTHlH0o8nkk4r4CDeXHC';

    protected static function tableName(): string
    {
        return 'user';
    }

    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public static function isValidEmail(string $email): bool
    {
        return filter_var(self::normalizeEmail($email), FILTER_VALIDATE_EMAIL) !== false;
    }

    public function findByEmail(string $email): bool
    {
        $this->eq('email', self::normalizeEmail($email))->find();

        return $this->isHydrated();
    }

    public function findById(int $id): bool
    {
        $this->find($id);

        return $this->isHydrated();
    }

    public function emailExists(string $email): bool
    {
        return $this->newQuery()->findByEmail($email);
    }

    public function register(string $email, string $plainPassword): self
    {
        $this->email = self::normalizeEmail($email);
        $this->setPassword($plainPassword);
        $this->cree_le = Token::now();
        $this->insert();

        return $this;
    }

    public function changePassword(string $newPlainPassword): void
    {
        $this->setPassword($newPlainPassword);
        $this->update();
    }

    public function authenticate(string $email, string $plainPassword): bool
    {
        if (!$this->findByEmail($email)) {
            password_verify($plainPassword, self::DUMMY_HASH);
            return false;
        }

        if (!password_verify($plainPassword, $this->mot_de_passe_hash)) {
            return false;
        }

        // Ré-hache si l'algorithme / le coût par défaut a changé
        if (password_needs_rehash($this->mot_de_passe_hash, PASSWORD_DEFAULT)) {
            $this->changePassword($plainPassword);
        }

        return true;
    }

    private function setPassword(string $plainPassword): void
    {
        $this->mot_de_passe_hash = password_hash($plainPassword, PASSWORD_DEFAULT);
    }
}
