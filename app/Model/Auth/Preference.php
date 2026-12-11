<?php

declare(strict_types=1);

namespace App\Model\Auth;

use App\Model\BaseModel;
use App\Utils\Token;

class Preference extends BaseModel
{
    protected static function tableName(): string
    {
        return 'preference_utilisateur';
    }

    /** Un compte qui n'a encore rien choisi reçoit les valeurs par défaut. */
    public function de(int $userId): self
    {
        $preference = $this->newQuery();
        $preference->eq('user_id', $userId)->find();
        if (!$preference->isHydrated()) {
            $preference->user_id = $userId;
            $preference->langue = 'fr';
            $preference->notifications = 1;
        }

        return $preference;
    }

    public function enregistrer(string $langue, bool $notifications): void
    {
        $this->newQuery()->execute(
            'INSERT INTO preference_utilisateur (user_id, langue, notifications, modifie_le) VALUES (?, ?, ?, ?)
             ON CONFLICT (user_id) DO UPDATE SET langue = excluded.langue,
                 notifications = excluded.notifications, modifie_le = excluded.modifie_le',
            [$this->user_id, $langue, $notifications ? 1 : 0, Token::now()]
        );
        $this->langue = $langue;
        $this->notifications = $notifications ? 1 : 0;
    }

    public function veutDesNotifications(): bool
    {
        return (int) $this->notifications === 1;
    }
}
