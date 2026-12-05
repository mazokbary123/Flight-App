<?php

declare(strict_types=1);

namespace App\Model\Auth;

use App\Model\BaseModel;
use App\Utils\Token;


class LoginAttempt extends BaseModel
{
    public const MAX_FAILURES_PER_EMAIL = 5;
    public const MAX_FAILURES_PER_IP = 20;
    /** Fenêtre de 15 minutes */
    public const WINDOW_SECONDS = 900;

    protected static function tableName(): string
    {
        return 'tentative_connexion';
    }

    public function record(string $email, string $ip, bool $success): void
    {
        $this->email = User::normalizeEmail($email);
        $this->adresse_ip = $ip;
        $this->reussie = $success ? 1 : 0;
        $this->cree_le = Token::now();
        $this->insert();
    }

    public function isBlocked(string $email, string $ip): bool
    {
        return $this->hasTooManyFailures('email', User::normalizeEmail($email), self::MAX_FAILURES_PER_EMAIL)
            || $this->hasTooManyFailures('adresse_ip', $ip, self::MAX_FAILURES_PER_IP);
    }

    private function hasTooManyFailures(string $column, string $value, int $max): bool
    {
        // limit($max) : on ne charge jamais plus de lignes que le seuil
        $failures = $this->newQuery()
            ->eq($column, $value)
            ->eq('reussie', 0)
            ->gt('cree_le', Token::now(-self::WINDOW_SECONDS))
            ->limit($max)
            ->findAll();

        return count($failures) >= $max;
    }
}
