<?php

declare(strict_types=1);

namespace App\Model\Boutique;

use App\Model\BaseModel;
use App\Utils\Token;

class JournalAction extends BaseModel
{
    protected static function tableName(): string
    {
        return 'journal_action';
    }

    public function enregistrer(string $tableCible, int $ligneId, string $action, int $auteurId, string $detail): void
    {
        $this->table_cible = $tableCible;
        $this->ligne_id = $ligneId;
        $this->action = $action;
        $this->auteur_id = $auteurId;
        $this->detail = $detail;
        $this->cree_le = Token::now();
        $this->insert();
    }

    public function deLigne(string $tableCible, int $ligneId): array
    {
        return $this->newQuery()
            ->select('journal_action.*', 'user.email AS auteur_email')
            ->join('user', 'user.id = journal_action.auteur_id', 'INNER')
            ->eq('table_cible', $tableCible)
            ->eq('ligne_id', $ligneId)
            ->order('journal_action.cree_le DESC, journal_action.id DESC')
            ->findAll();
    }
}
