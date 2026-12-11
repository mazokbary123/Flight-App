<?php

declare(strict_types=1);

namespace App\Utils;

use App\Model\Auth\User;

/**
 * Textes du site dans la langue choisie. Le français est écrit dans les vues ; app/lang/en.php et
 * app/lang/mg.php donnent la traduction. Un texte sans traduction reste en français.
 */
final class Traducteur
{
    private string $dossier;
    private string $langue = 'fr';
    private array $textes = [];

    public function __construct(string $dossier)
    {
        $this->dossier = $dossier;
    }

    public function choisir(string $langue): void
    {
        $this->langue = isset(User::LANGUES[$langue]) ? $langue : 'fr';
        $fichier = $this->dossier . '/' . $this->langue . '.php';
        $this->textes = is_file($fichier) ? require $fichier : [];
    }

    public function langue(): string
    {
        return $this->langue;
    }

    /** traduire('Page %d sur %d', 2, 5) → « Page 2 of 5 » en anglais */
    public function traduire(string $texte, string|int ...$valeurs): string
    {
        $traduction = $this->textes[$texte] ?? $texte;

        return $valeurs === [] ? $traduction : sprintf($traduction, ...$valeurs);
    }
}
