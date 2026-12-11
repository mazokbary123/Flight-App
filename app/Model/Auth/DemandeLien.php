<?php

declare(strict_types=1);

namespace App\Model\Auth;

use App\Model\BaseModel;
use App\Utils\Token;

/** Demandes de lien par e-mail : limite leur nombre, que le compte existe ou non. */
class DemandeLien extends BaseModel
{
    public const MAX_PAR_EMAIL = 3;
    public const MAX_PAR_IP = 10;
    /** Fenêtre d'une heure */
    public const FENETRE_SECONDES = 3600;

    protected static function tableName(): string
    {
        return 'demande_lien';
    }

    public function enregistrer(string $email, string $ip): void
    {
        $demande = $this->newQuery();
        $demande->email = User::normalizeEmail($email);
        $demande->adresse_ip = $ip;
        $demande->cree_le = Token::now();
        $demande->insert();
    }

    public function estBloquee(string $email, string $ip): bool
    {
        return $this->nombre('email', User::normalizeEmail($email)) >= self::MAX_PAR_EMAIL
            || $this->nombre('adresse_ip', $ip) >= self::MAX_PAR_IP;
    }

    private function nombre(string $colonne, string $valeur): int
    {
        return $this->newQuery()
            ->eq($colonne, $valeur)
            ->gt('cree_le', Token::now(-self::FENETRE_SECONDES))
            ->count();
    }
}
