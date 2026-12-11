<?php

declare(strict_types=1);

namespace App\Utils;

use App\Model\Auth\User;
use App\Model\Boutique\Commande;
use flight\database\SimplePdo;

/** Prévient le client (e-mail simulé) quand sa commande change de statut, s'il a gardé les notifications. */
final class NotificationCommande
{
    private SimplePdo $db;
    private EmailSimule $email;

    public function __construct(SimplePdo $db, EmailSimule $email)
    {
        $this->db = $db;
        $this->email = $email;
    }

    public function statutChange(Commande $commande): void
    {
        $client = new User($this->db);
        if (!$client->findById((int) $commande->user_id) || !$client->preferences()->veutDesNotifications()) {
            return;
        }

        $statut = Commande::STATUTS[$commande->statut];
        $this->email->envoyer(
            $client->email,
            'Commande n° ' . $commande->id . ' : ' . $statut,
            'Votre commande n° ' . $commande->id . ' est maintenant « ' . $statut . ' ».'
            . "\n\nPour ne plus recevoir ces messages : Mon compte, partie Préférences."
        );
    }
}
