<?php

declare(strict_types=1);

namespace App\Model\Boutique;

use App\Model\Auth\User;
use App\Model\BaseModel;
use App\Utils\Token;

/** Journal des actions sensibles : qui, quoi, quand. Jamais de mot de passe ni de jeton ici. */
class JournalAction extends BaseModel
{
    public const ACTIONS = [
        'connexion_echouee' => 'Connexion échouée',
        'suppression' => 'Suppression (corbeille)',
        'restauration' => 'Restauration',
        'suppression_definitive' => 'Suppression définitive',
        'changement_role' => 'Changement de rôle',
        'mot_de_passe_change' => 'Mot de passe changé',
        'mot_de_passe_reinitialise' => 'Mot de passe réinitialisé',
        'email_change' => 'Adresse e-mail changée',
    ];

    protected static function tableName(): string
    {
        return 'journal_action';
    }

    public function enregistrer(string $tableCible, int $ligneId, string $action, int $auteurId, string $detail): void
    {
        $auteur = $this->related(User::class);

        $ligne = $this->newQuery();
        $ligne->table_cible = $tableCible;
        $ligne->ligne_id = $ligneId;
        $ligne->action = $action;
        $ligne->auteur_id = $auteurId;
        $ligne->email = $auteur->findById($auteurId) ? $auteur->email : '';
        $ligne->detail = $detail;
        $ligne->cree_le = Token::now();
        $ligne->insert();
    }

    /** Personne n'est connecté : on note l'adresse tapée et l'adresse IP. */
    public function connexionEchouee(string $email, string $ip): void
    {
        $ligne = $this->newQuery();
        $ligne->table_cible = 'user';
        $ligne->action = 'connexion_echouee';
        // Un mot de passe tapé par erreur dans le champ e-mail ne doit pas finir dans le journal
        $ligne->email = User::isValidEmail($email) ? User::normalizeEmail($email) : '(adresse non valide)';
        $ligne->adresse_ip = $ip;
        $ligne->cree_le = Token::now();
        $ligne->insert();
    }

    /** Une page du journal, du plus récent au plus ancien. $filtres : action, q (e-mail), du, au */
    public function lister(array $filtres, int $debut, int $nombre): array
    {
        return $this->filtrer($filtres)
            ->order('cree_le DESC, id DESC')
            ->limit($nombre)
            ->offset($debut)
            ->findAll();
    }

    public function compter(array $filtres): int
    {
        return $this->filtrer($filtres)->count();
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

    private function filtrer(array $filtres): self
    {
        $requete = $this->newQuery();
        if (isset(self::ACTIONS[$filtres['action']])) {
            $requete->eq('action', $filtres['action']);
        }
        if ($filtres['q'] !== '') {
            $requete->like('email', '%' . $filtres['q'] . '%');
        }
        if ($filtres['du'] !== '') {
            $requete->gte('cree_le', $filtres['du']);
        }
        if ($filtres['au'] !== '') {
            $requete->lt('cree_le', date('Y-m-d', (int) strtotime($filtres['au'] . ' +1 day')));
        }

        return $requete;
    }
}
