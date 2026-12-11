<?php

declare(strict_types=1);

namespace App\Utils;

use App\Model\Auth\JetonCompte;
use App\Model\Auth\User;
use flight\database\SimplePdo;

/** Crée les liens à usage unique et les envoie par e-mail. */
final class LiensCompte
{
    private SimplePdo $db;
    private EmailSimule $email;

    public function __construct(SimplePdo $db, EmailSimule $email)
    {
        $this->db = $db;
        $this->email = $email;
    }

    public function motDePasse(User $user): void
    {
        $jeton = (new JetonCompte($this->db))->creer(JetonCompte::MOT_DE_PASSE, $user->id, $user->email);
        $this->email->envoyer(
            $user->email,
            'Choisir un nouveau mot de passe',
            "Ouvrez ce lien (valable 30 minutes, une seule fois) :\n"
            . $this->email->lien('reset-password', $jeton)
            . "\n\nSi vous n'avez rien demandé, ignorez ce message."
        );
    }

    /** $adresse : l'adresse à vérifier (celle de l'inscription, ou la nouvelle adresse demandée). */
    public function verification(User $user, string $adresse): void
    {
        $jeton = (new JetonCompte($this->db))->creer(JetonCompte::EMAIL, $user->id, $adresse);
        $this->email->envoyer(
            $adresse,
            'Vérifier votre adresse e-mail',
            "Ouvrez ce lien (valable 24 heures, une seule fois) :\n" . $this->email->lien('verifier-email', $jeton)
        );
    }
}
