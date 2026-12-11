<?php

declare(strict_types=1);

namespace App\Utils;

/** Envoi d'e-mail simulé : le message est ajouté à un fichier (app/log/emails.log, non versionné). */
final class EmailSimule
{
    private string $fichier;
    private string $adresseDuSite;

    public function __construct(string $fichier, string $adresseDuSite)
    {
        $this->fichier = $fichier;
        $this->adresseDuSite = rtrim($adresseDuSite, '/') . '/';
    }

    public function envoyer(string $destinataire, string $sujet, string $texte): void
    {
        $message = '--- ' . Token::now() . " UTC ---\n"
            . 'À : ' . $destinataire . "\n"
            . 'Sujet : ' . $sujet . "\n\n"
            . $texte . "\n\n";
        file_put_contents($this->fichier, $message, FILE_APPEND | LOCK_EX);
    }

    /** L'adresse du site vient de config.php, jamais de la requête (elle pourrait être falsifiée). */
    public function lien(string $chemin, string $jeton): string
    {
        return $this->adresseDuSite . $chemin . '?jeton=' . $jeton;
    }
}
