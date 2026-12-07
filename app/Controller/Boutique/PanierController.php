<?php

declare(strict_types=1);

namespace App\Controller\Boutique;

use App\Controller\BaseController;
use App\Model\Auth\User;
use App\Model\Boutique\PanierLigne;
use App\Model\Boutique\Produit;
use App\Utils\Auth;
use App\Utils\BoutiqueValidator;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * Le panier de l'utilisateur connecté.
 * Toutes les requêtes utilisent l'id de l'utilisateur connecté : on ne peut pas toucher au panier d'un autre.
 */
class PanierController extends BaseController
{
    private SimplePdo $db;
    private Auth $auth;
    private Flash $flash;

    public function __construct(Engine $app, SimplePdo $db, Auth $auth, Flash $flash)
    {
        parent::__construct($app);
        $this->db = $db;
        $this->auth = $auth;
        $this->flash = $flash;
    }

    /** GET /panier */
    public function afficher(): void
    {
        $user = $this->auth->user();
        if ($user !== null) {
            $this->afficherPanier($user, [], [], 200);
        }
    }

    /** POST /panier/@id : changer la quantité d'un produit */
    public function modifierQuantite(string $id): void
    {
        $user = $this->auth->user();
        $produit = new Produit($this->db);
        $panier = new PanierLigne($this->db);
        if ($user === null || !$produit->trouver((int) $id) || $panier->quantiteDe($user->id, $produit->id) === 0) {
            $this->notFound('Ce produit n\'est pas dans votre panier.');
            return;
        }

        $quantite = $this->input('quantite');
        $erreurs = BoutiqueValidator::verifierQuantite($quantite, $produit->stock);
        if ($erreurs !== []) {
            // Erreur et saisie affichées sur la ligne du produit concerné
            $this->afficherPanier($user, [$produit->id => $erreurs['quantite']], [$produit->id => $quantite], 422);
            return;
        }

        $panier->definirQuantite($user->id, $produit->id, (int) $quantite);
        $this->flash->succes('Quantité de « ' . $produit->nom . ' » mise à jour.');
        $this->app->redirect('/panier');
    }

    /** POST /panier/@id/retirer */
    public function retirer(string $id): void
    {
        $user = $this->auth->user();
        if ($user !== null) {
            (new PanierLigne($this->db))->retirer($user->id, (int) $id);
            $this->flash->succes('Produit retiré du panier.');
        }
        $this->app->redirect('/panier');
    }

    private function afficherPanier(User $user, array $erreurs, array $saisies, int $status): void
    {
        $lignes = (new PanierLigne($this->db))->lignesDe($user->id);

        $this->renderWithStatus('boutique/panier', [
            'lignes' => $lignes,
            'total' => PanierLigne::total($lignes),
            'erreurs' => $erreurs, // [id produit => message]
            'saisies' => $saisies, // [id produit => quantité tapée]
        ], $status);
    }
}
