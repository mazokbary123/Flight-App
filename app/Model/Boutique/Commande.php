<?php

declare(strict_types=1);

namespace App\Model\Boutique;

use App\Model\Auth\User;
use App\Model\BaseModel;
use App\Utils\BoutiqueValidator;
use App\Utils\Token;

class Commande extends BaseModel
{
    // En retard : toujours « en attente » après 2 jours
    public const DELAI_RETARD_JOURS = 2;

    public const STATUTS = [
        'en_attente' => 'En attente',
        'expediee' => 'Expédiée',
        'livree' => 'Livrée',
        'annulee' => 'Annulée',
    ];

    protected static function tableName(): string
    {
        return 'commande';
    }

    public function lister(array $filtres, ?int $userId, int $debut, int $nombre): array
    {
        $colonnesTri = ['id' => 'commande.id', 'date' => 'commande.cree_le', 'total' => 'commande.total', 'statut' => 'commande.statut'];
        $colonne = $colonnesTri[$filtres['tri']] ?? 'commande.cree_le';
        $ordre = $filtres['ordre'] === 'asc' ? 'ASC' : 'DESC';

        return $this->filtrer($filtres, $userId)
            ->order($colonne . ' ' . $ordre . ', commande.id DESC')
            ->limit($nombre)
            ->offset($debut)
            ->findAll();
    }

    public function compter(array $filtres, ?int $userId): int
    {
        return $this->filtrer($filtres, $userId)->count();
    }

    
    public function trouverPour(int $id, User $lecteur): bool
    {
        $this->select('commande.*', 'user.email AS client_email')
            ->join('user', 'user.id = commande.user_id', 'INNER')
            ->eq('commande.id', $id);
        if (!$lecteur->voitToutesLesCommandes()) {
            $this->eq('commande.user_id', $lecteur->id);
        }
        $this->find();

        return $this->isHydrated();
    }

    /** Produits de la commande (avec leur nom). */
    public function lignes(): array
    {
        return $this->related(CommandeLigne::class)->deCommande($this->id);
    }

    /** Changements de statut, du plus ancien au plus récent. */
    public function historique(): array
    {
        return $this->related(CommandeHistorique::class)->deCommande($this->id);
    }

        // ===================== VALIDATION (formulaire du site et API) =====================

    /** $donnees : adresse, lignes [['produit_id' => 1, 'quantite' => 2], ...]. Renvoie [champ => message], vide si tout va bien. */
    public function valider(array $donnees): array
    {
        $erreurs = [];
        $adresse = $donnees['adresse'] ?? null;
        if (!is_string($adresse)) {
            $erreurs['adresse'] = 'obligatoire';
        } else {
            $erreurs += BoutiqueValidator::verifierAdresse($adresse);
        }

        $erreurLignes = $this->erreurLignes($donnees['lignes'] ?? null);
        if ($erreurLignes !== null) {
            $erreurs['lignes'] = $erreurLignes;
        }

        return $erreurs;
    }

    public static function validerStatut(mixed $statut): array
    {
        if (!is_string($statut) || !isset(self::STATUTS[$statut])) {
            return ['statut' => 'en_attente, expediee, livree ou annulee attendu'];
        }

        return [];
    }

    private function erreurLignes(mixed $lignes): ?string
    {
        if (!is_array($lignes) || $lignes === []) {
            return 'au moins une ligne attendue';
        }

        $dejaVus = [];
        foreach (array_values($lignes) as $numero => $ligne) {
            $position = 'ligne ' . ($numero + 1) . ' : ';
            if (!is_array($ligne) || !is_int($ligne['produit_id'] ?? null) || !is_int($ligne['quantite'] ?? null)) {
                return $position . 'produit_id et quantite (nombres entiers) attendus';
            }
            if ($ligne['quantite'] < 1) {
                return $position . 'quantite doit être au moins 1';
            }
            if (isset($dejaVus[$ligne['produit_id']])) {
                return $position . 'produit en double';
            }
            if (!$this->related(Produit::class)->trouver($ligne['produit_id'])) {
                return $position . 'le produit ' . $ligne['produit_id'] . ' n\'est pas en vente';
            }
            $dejaVus[$ligne['produit_id']] = true;
        }

        return null;
    }

    // ===================== CRÉATION =====================

    /** Commande du site : les lignes viennent du panier, qui est vidé ensuite. */
    public function passerCommande(int $userId, string $adresse): self
    {
        return $this->transaction(function () use ($userId, $adresse): self {
            $panier = $this->related(PanierLigne::class);
            $lignes = [];
            foreach ($panier->lignesDe($userId) as $ligne) {
                $lignes[] = ['produit_id' => (int) $ligne->produit_id, 'quantite' => (int) $ligne->quantite];
            }
            if ($lignes === []) {
                throw new CommandeException('Votre panier est vide.');
            }

            $commande = $this->enregistrer($userId, $adresse, $lignes, ' Modifiez la quantité dans votre panier.');
            $panier->vider($userId);

            return $commande;
        });
    }

    /** Commande de l'API : $lignes = [['produit_id' => 1, 'quantite' => 2], ...] */
    public function creer(int $userId, string $adresse, array $lignes): self
    {
        return $this->transaction(function () use ($userId, $adresse, $lignes): self {
            return $this->enregistrer($userId, $adresse, $lignes, '');
        });
    }

    public function estEnRetard(): bool
    {
        return $this->statut === 'en_attente' && $this->cree_le < self::limiteRetard();
    }

    /** Une commande en attente créée avant cette date est en retard. */
    private static function limiteRetard(): string
    {
        return Token::now(-self::DELAI_RETARD_JOURS * 86400);
    }

    /** Statuts vers lesquels l'admin peut faire passer la commande. */
    public function statutsSuivants(): array
    {
        if ($this->statut === 'en_attente') {
            return ['expediee', 'annulee'];
        }
        if ($this->statut === 'expediee') {
            return ['livree'];
        }

        return []; 
    }

    public function peutEtreAnnuleePar(User $user): bool
    {
        $estProprietaire = (int) $this->user_id === (int) $user->id;

        return $this->statut === 'en_attente' && ($estProprietaire || $user->isAdmin());
    }

    public function changerStatut(string $statut, int $auteurId): void
    {
        if (!in_array($statut, $this->statutsSuivants(), true)) {
            throw new CommandeException('Impossible de passer une commande « ' . self::STATUTS[$this->statut]
                . ' » au statut « ' . (self::STATUTS[$statut] ?? $statut) . ' ».');
        }

        $ancien = $this->statut;
        $this->transaction(function () use ($ancien, $statut, $auteurId): void {
            // « AND statut = ancien » : deux clics en même temps ne changent la commande qu'une fois
            $modifie = $this->newQuery()->execute(
                'UPDATE commande SET statut = ? WHERE id = ? AND statut = ?',
                [$statut, $this->id, $ancien]
            )->rowCount();
            if ($modifie === 0) {
                throw new CommandeException('Le statut de cette commande vient d\'être changé. Rechargez la page.');
            }

            // Une commande annulée rend ses produits au stock
            if ($statut === 'annulee') {
                foreach ($this->lignes() as $ligne) {
                    $this->newQuery()->execute(
                        'UPDATE produit SET stock = stock + ? WHERE id = ?',
                        [$ligne->quantite, $ligne->produit_id]
                    );
                }
            }
            $this->statut = $statut;
            $this->noterHistorique($ancien, $statut, $auteurId);
        });
    }


    /** Le prix et le total sont calculés ici, jamais envoyés par le client. */
    private function enregistrer(int $userId, string $adresse, array $lignes, string $conseil): self
    {
        $produits = [];
        $total = 0;
        foreach ($lignes as $ligne) {
            $produit = $this->related(Produit::class);
            if (!$produit->trouver($ligne['produit_id'])) {
                throw new CommandeException('Le produit n° ' . $ligne['produit_id'] . ' n\'est pas en vente.');
            }
            $produits[] = [$produit, $ligne['quantite']];
            $total += $produit->prix * $ligne['quantite'];
        }

        $commande = $this->newQuery();
        $commande->user_id = $userId;
        $commande->statut = 'en_attente';
        $commande->adresse = $adresse;
        $commande->total = $total;
        $commande->cree_le = Token::now();
        $commande->insert();

        foreach ($produits as [$produit, $quantite]) {
            // On retire du stock seulement s'il en reste assez (protège contre 2 achats en même temps)
            $modifie = $this->newQuery()->execute(
                'UPDATE produit SET stock = stock - ? WHERE id = ? AND stock >= ?',
                [$quantite, $produit->id, $quantite]
            )->rowCount();
            if ($modifie === 0) {
                throw new CommandeException('Stock insuffisant pour « ' . $produit->nom . ' » : il en reste '
                    . $produit->stock . '.' . $conseil);
            }

            $commandeLigne = $this->related(CommandeLigne::class);
            $commandeLigne->commande_id = $commande->id;
            $commandeLigne->produit_id = $produit->id;
            $commandeLigne->quantite = $quantite;
            $commandeLigne->prix_unitaire = $produit->prix;
            $commandeLigne->insert();
        }

        $commande->noterHistorique(null, 'en_attente', $userId);

        return $commande;
    }

    private function noterHistorique(?string $ancien, string $statut, int $auteurId): void
    {
        $historique = $this->related(CommandeHistorique::class);
        $historique->commande_id = $this->id;
        $historique->ancien_statut = $ancien;
        $historique->statut = $statut;
        $historique->auteur_id = $auteurId;
        $historique->cree_le = Token::now();
        $historique->insert();
    }

    private function filtrer(array $filtres, ?int $userId): self
    {
        $requete = $this->newQuery()
            ->select('commande.*', 'user.email AS client_email')
            ->join('user', 'user.id = commande.user_id', 'INNER');
        if ($userId !== null) {
            $requete->eq('commande.user_id', $userId);
        }
        if (isset(self::STATUTS[$filtres['statut']])) {
            $requete->eq('commande.statut', $filtres['statut']);
        }
        if ($filtres['q'] !== '') {
            $requete->like('user.email', '%' . $filtres['q'] . '%');
        }
        if (($filtres['retard'] ?? '') === '1') {
            $requete->eq('commande.statut', 'en_attente')->lt('commande.cree_le', self::limiteRetard());
        }
        // Période : du (inclus) au (inclus), dates au format AAAA-MM-JJ déjà vérifiées par le contrôleur
        if (($filtres['du'] ?? '') !== '') {
            $requete->gte('commande.cree_le', $filtres['du']);
        }
        if (($filtres['au'] ?? '') !== '') {
            $requete->lt('commande.cree_le', date('Y-m-d', (int) strtotime($filtres['au'] . ' +1 day')));
        }

        return $requete;
    }
}
