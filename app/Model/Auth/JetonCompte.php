<?php

declare(strict_types=1);

namespace App\Model\Auth;

use App\Model\BaseModel;
use App\Utils\Token;

/** Jeton d'un lien envoyé par e-mail : il expire et ne sert qu'une fois. */
class JetonCompte extends BaseModel
{
    public const MOT_DE_PASSE = 'mot_de_passe';
    public const EMAIL = 'email';

    // Durée de validité en secondes : 30 minutes et 24 heures
    public const DUREES = [self::MOT_DE_PASSE => 30 * 60, self::EMAIL => 24 * 60 * 60];

    protected static function tableName(): string
    {
        return 'jeton_compte';
    }

    /** Renvoie le jeton en clair, à mettre dans le lien. La base ne garde que son hash. */
    public function creer(string $type, int $userId, string $email): string
    {
        // Un nouveau lien annule les anciens
        $this->newQuery()->execute(
            'UPDATE jeton_compte SET utilise_le = ? WHERE user_id = ? AND type = ? AND utilise_le IS NULL',
            [Token::now(), $userId, $type]
        );

        $jeton = Token::generate();
        $ligne = $this->newQuery();
        $ligne->user_id = $userId;
        $ligne->type = $type;
        $ligne->jeton_hash = hash('sha256', $jeton);
        $ligne->email = $email;
        $ligne->expire_le = Token::now(self::DUREES[$type]);
        $ligne->cree_le = Token::now();
        $ligne->insert();

        return $jeton;
    }

    /** Charge le jeton. Renvoie false s'il est inconnu, expiré ou déjà utilisé. */
    public function trouverValable(string $type, string $jeton): bool
    {
        $this->eq('type', $type)
            ->eq('jeton_hash', hash('sha256', $jeton))
            ->isNull('utilise_le')
            ->gt('expire_le', Token::now())
            ->find();

        return $this->isHydrated();
    }

    /** Marque le jeton comme utilisé. Renvoie false si une autre requête l'a utilisé juste avant. */
    public function consommer(): bool
    {
        return $this->newQuery()->execute(
            'UPDATE jeton_compte SET utilise_le = ? WHERE id = ? AND utilise_le IS NULL',
            [Token::now(), $this->id]
        )->rowCount() === 1;
    }
}
