<?php

declare(strict_types=1);

namespace App\Model\Auth;

use App\Model\BaseModel;
use App\Utils\Token;

/** Les formulaires déjà enregistrés, reconnus par leur clé unique. */
class EnvoiFormulaire extends BaseModel
{
    private const DUREE = 86400; // on oublie les clés après 24 heures

    protected static function tableName(): string
    {
        return 'envoi_formulaire';
    }

    /** L'adresse où le premier envoi a mené, ou null si cette clé est nouvelle. */
    public function retourDe(int $userId, string $cle): ?string
    {
        $envoi = $this->newQuery();
        $envoi->eq('user_id', $userId)->eq('cle', $cle)->find();

        return $envoi->isHydrated() ? $envoi->retour : null;
    }

    public function enregistrer(int $userId, string $cle, string $retour): void
    {
        $this->newQuery()->execute('DELETE FROM envoi_formulaire WHERE cree_le < ?', [Token::now(-self::DUREE)]);
        $this->newQuery()->execute(
            'INSERT OR IGNORE INTO envoi_formulaire (user_id, cle, retour, cree_le) VALUES (?, ?, ?, ?)',
            [$userId, $cle, $retour, Token::now()]
        );
    }
}
