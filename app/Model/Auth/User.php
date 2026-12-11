<?php

declare(strict_types=1);

namespace App\Model\Auth;

use App\Model\BaseModel;
use App\Utils\Token;

class User extends BaseModel
{
    // Les 3 rôles possibles (code enregistré en base => texte affiché)
    public const ROLES = ['client' => 'Client', 'admin' => 'Administrateur', 'gestionnaire' => 'Gestionnaire'];

    // Langues proposées dans les préférences (code enregistré en base => texte affiché)
    public const LANGUES = ['fr' => 'Français', 'mg' => 'Malagasy', 'en' => 'English'];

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
        // Un nouveau compte est toujours « client » : le rôle ne vient jamais du formulaire
        $this->role = 'client';
        $this->email_verifie_le = null;
        $this->email_en_attente = null;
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


    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isGestionnaire(): bool
    {
        return $this->role === 'gestionnaire';
    }

    // Seul le client a un panier et passe des commandes
    public function isClient(): bool
    {
        return $this->role === 'client';
    }

    // L'admin et le gestionnaire voient les commandes de tous les clients
    public function voitToutesLesCommandes(): bool
    {
        return $this->isAdmin() || $this->isGestionnaire();
    }

    public function changerRole(string $role): void
    {
        $this->role = $role;
        $this->update();
    }

    // ===================== PROFIL ET PARAMÈTRES (besoin 9) =====================

    public function verifierMotDePasse(string $motDePasse): bool
    {
        return password_verify($motDePasse, $this->mot_de_passe_hash);
    }

    /** Le rôle n'est jamais modifié ici : seul un administrateur le change (page Autorisations). */
    public function modifierNom(string $nom): void
    {
        $this->nom = trim($nom);
        $this->update();
    }

    public function preferences(): Preference
    {
        return $this->related(Preference::class)->de($this->id);
    }

    public function modifierPreferences(string $langue, bool $notifications): void
    {
        $this->preferences()->enregistrer($langue, $notifications);
    }

    // ===================== VÉRIFICATION DE L'ADRESSE E-MAIL =====================

    public function emailVerifie(): bool
    {
        return $this->email_verifie_le !== null;
    }

    /** L'adresse qui attend une confirmation, ou null s'il n'y en a pas. */
    public function adresseAVerifier(): ?string
    {
        return $this->email_en_attente ?? ($this->emailVerifie() ? null : $this->email);
    }

    /** L'ancienne adresse reste utilisée jusqu'à la confirmation de la nouvelle. */
    public function demanderNouvelEmail(string $email): void
    {
        $this->email_en_attente = self::normalizeEmail($email);
        $this->update();
    }

    /** Appelé quand le lien envoyé à $email est ouvert. Renvoie false si cette adresse n'est plus attendue ou plus libre. */
    public function confirmerEmail(string $email): bool
    {
        if ($email === $this->email_en_attente) {
            if ($this->emailExists($email)) {
                return false;
            }
            $this->email = $email;
            $this->email_en_attente = null;
        } elseif ($email !== $this->email) {
            return false;
        }

        $this->email_verifie_le = Token::now();
        $this->update();

        return true;
    }

    // ===================== LISTE (page Autorisations) =====================

    /** Les comptes d'une page. $filtres : q (e-mail cherché), role, tri, ordre */
    public function lister(array $filtres, int $debut, int $nombre): array
    {
        $colonnesTri = ['email' => 'email', 'role' => 'role', 'date' => 'cree_le'];
        $colonne = $colonnesTri[$filtres['tri']] ?? 'email';
        $ordre = $filtres['ordre'] === 'desc' ? 'DESC' : 'ASC';

        return $this->filtrer($filtres)
            ->order($colonne . ' ' . $ordre . ', id ASC')
            ->limit($nombre)
            ->offset($debut)
            ->findAll();
    }

    public function compter(array $filtres): int
    {
        return $this->filtrer($filtres)->count();
    }

    private function filtrer(array $filtres): self
    {
        // Pour une liste, on ne lit jamais le mot de passe haché
        $requete = $this->newQuery()->select('id', 'email', 'role', 'cree_le');
        if ($filtres['q'] !== '') {
            $requete->like('email', '%' . $filtres['q'] . '%');
        }
        if (isset(self::ROLES[$filtres['role']])) {
            $requete->eq('role', $filtres['role']);
        }

        return $requete;
    }

    private function setPassword(string $plainPassword): void
    {
        $this->mot_de_passe_hash = password_hash($plainPassword, PASSWORD_DEFAULT);
    }
}
