<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

/**
 * Besoin 10 : message de retour affiché UNE fois, sur la page suivante (après une redirection).
 *
 * Exemple dans un contrôleur :
 *   $this->flash->succes('Produit enregistré.');
 *   $this->app->redirect('/produits/12');   // la page 12 affiche le message (layout/header.php)
 *
 * Le message attend dans la session PHP jusqu'à son affichage : il ne disparaît pas avant d'avoir été vu.
 */
final class Flash
{
    private const CLE = 'messages_flash';

    private Session $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function succes(string $texte): void
    {
        $this->ajouter('succes', $texte);
    }

    public function erreur(string $texte): void
    {
        $this->ajouter('erreur', $texte);
    }

    /** Les messages en attente : [['type' => 'succes'|'erreur', 'texte' => ...], ...]. Ils sont effacés une fois lus. */
    public function lire(): array
    {
        $messages = $this->session->get(self::CLE, []);
        $this->session->delete(self::CLE);

        return is_array($messages) ? $messages : [];
    }

    private function ajouter(string $type, string $texte): void
    {
        $messages = $this->session->get(self::CLE, []);
        if (!is_array($messages)) {
            $messages = [];
        }
        $messages[] = ['type' => $type, 'texte' => $texte];
        $this->session->set(self::CLE, $messages);
    }
}
