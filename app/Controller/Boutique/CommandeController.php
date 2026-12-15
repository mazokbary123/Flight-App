<?php

declare(strict_types=1);

namespace App\Controller\Boutique;

use App\Controller\BaseController;
use App\Model\Auth\User;
use App\Model\Boutique\Commande;
use App\Model\Boutique\CommandeException;
use App\Model\Boutique\PanierLigne;
use App\Utils\Auth;
use App\Utils\Flash;
use App\Utils\NotificationCommande;
use flight\database\SimplePdo;
use flight\Engine;


class CommandeController extends BaseController
{
    private const PAR_PAGE = 10;

    // Filtres de la liste : /commandes?statut=livree&q=client@...&tri=total&ordre=asc
    private const FILTRES = ['q', 'statut', 'retard', 'du', 'au', 'tri', 'ordre'];

    private SimplePdo $db;
    private Auth $auth;
    private Flash $flash;
    private NotificationCommande $notification;

    public function __construct(Engine $app, SimplePdo $db, Auth $auth, Flash $flash, NotificationCommande $notification)
    {
        parent::__construct($app);
        $this->db = $db;
        $this->auth = $auth;
        $this->flash = $flash;
        $this->notification = $notification;
    }

    // ===================== CLIENT =====================

    /** GET /commande : récapitulatif du panier + adresse de livraison */
    public function formulaire(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            return;
        }
        if ((new PanierLigne($this->db))->lignesDe($user->id) === []) {
            $this->app->redirect('/panier');
            return;
        }

        $this->afficherFormulaire($user, '', [], 200);
    }

    /** POST /commande : créer la commande à partir du panier */
    public function valider(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            return;
        }

        // Double clic : la 1re requête a déjà vidé le panier, on montre simplement les commandes
        if ((new PanierLigne($this->db))->lignesDe($user->id) === []) {
            $this->app->redirect('/commandes');
            return;
        }

        // Même vérification que l'API (Commande::valider)
        $adresse = trim($this->input('adresse'));
        $lignes = [];
        foreach ((new PanierLigne($this->db))->lignesDe($user->id) as $ligne) {
            $lignes[] = ['produit_id' => (int) $ligne->produit_id, 'quantite' => (int) $ligne->quantite];
        }
        $erreurs = (new Commande($this->db))->valider(['adresse' => $adresse, 'lignes' => $lignes]);
        if (isset($erreurs['lignes'])) {
            $erreurs['panier'] = 'Votre panier contient un produit qui n\'est plus en vente.';
        }
        if ($erreurs !== []) {
            $this->afficherFormulaire($user, $adresse, $erreurs, 422);
            return;
        }

        try {
            $commande = (new Commande($this->db))->passerCommande($user->id, $adresse);
        } catch (CommandeException $exception) {
            // Ex. stock insuffisant : on ré-affiche le formulaire avec le message
            $this->afficherFormulaire($user, $adresse, ['panier' => $exception->getMessage()], 409);
            return;
        }

        $this->flash->succes('Votre commande n° ' . $commande->id . ' est enregistrée. Merci !');
        $this->app->redirect('/commandes/' . $commande->id);
    }

    /** GET /commandes : ses commandes (client) ou toutes les commandes, en lecture seule (gestionnaire) */
    public function mesCommandes(): void
    {
        $user = $this->auth->user();
        if ($user !== null) {
            $this->afficherListe('boutique/commandes', $user->voitToutesLesCommandes() ? null : $user->id);
        }
    }

    /** GET /commandes/@id : détail (la commande d'un autre client répond 404) */
    public function detail(string $id): void
    {
        $user = $this->auth->user();
        $commande = new Commande($this->db);
        if ($user === null || !$commande->trouverPour((int) $id, $user)) {
            $this->notFound('Cette commande n\'existe pas.');
            return;
        }

        $this->afficherDetail($commande, $user, '', 200);
    }

    /** POST /commandes/@id/annuler */
    public function annuler(string $id): void
    {
        $user = $this->auth->user();
        $commande = new Commande($this->db);
        if ($user === null || !$commande->trouverPour((int) $id, $user)) {
            $this->notFound('Cette commande n\'existe pas.');
            return;
        }
        if (!$commande->peutEtreAnnuleePar($user)) {
            $this->afficherDetail($commande, $user, 'Cette commande ne peut plus être annulée.', 409);
            return;
        }

        try {
            $commande->changerStatut('annulee', $user->id);
        } catch (CommandeException $exception) {
            $this->afficherDetail($commande, $user, $exception->getMessage(), 409);
            return;
        }
        $this->flash->succes('La commande n° ' . $commande->id . ' est annulée. Les produits sont remis en stock.');
        $this->app->redirect('/commandes/' . $commande->id);
    }

    // ===================== ADMIN =====================

    /** GET /admin/commandes : toutes les commandes */
    public function adminListe(): void
    {
        $this->afficherListe('admin/commandes', null);
    }

    /** POST /admin/commandes/@id/statut */
    public function changerStatut(string $id): void
    {
        $admin = $this->auth->user();
        $commande = new Commande($this->db);
        if ($admin === null || !$commande->trouverPour((int) $id, $admin)) {
            $this->notFound('Cette commande n\'existe pas.');
            return;
        }

        try {
            $commande->changerStatut($this->input('statut'), $admin->id);
        } catch (CommandeException $exception) {
            $this->afficherDetail($commande, $admin, $exception->getMessage(), 422);
            return;
        }

        $this->notification->statutChange($commande);
        $this->flash->succes('Commande n° ' . $commande->id . ' : statut « ' . Commande::STATUTS[$commande->statut] . ' ».');
        $this->app->redirect('/commandes/' . $commande->id);
    }

    // ===================== API JSON =====================

    /** GET /api/commandes : mes commandes */
    public function apiMesCommandes(): void
    {
        $user = $this->auth->user();
        if ($user !== null) {
            $this->apiListe($user->voitToutesLesCommandes() ? null : $user->id);
        }
    }

    /** GET /api/admin/commandes : toutes les commandes (admin) */
    public function apiToutes(): void
    {
        $this->apiListe(null);
    }

    /** GET /api/commandes/@id */
    public function apiDetail(string $id): void
    {
        $user = $this->auth->user();
        $commande = new Commande($this->db);
        if ($user === null || !$commande->trouverPour((int) $id, $user)) {
            $this->app->json(['erreur' => 'Commande introuvable.'], 404);
            return;
        }

        $lignes = [];
        foreach ($commande->lignes() as $ligne) {
            $lignes[] = ['produit_id' => $ligne->produit_id, 'nom' => $ligne->nom, 'quantite' => $ligne->quantite, 'prix_unitaire' => $ligne->prix_unitaire];
        }

        $json = $this->versJson($commande);
        $json['adresse'] = $commande->adresse;
        $json['lignes'] = $lignes;
        $this->app->json($json);
    }

    // ===================== OUTILS =====================

    /** $userId : seulement ses commandes (client) ou null pour toutes (admin). */
    private function afficherListe(string $vue, ?int $userId): void
    {
        $filtres = $this->sansDatesInvalides($this->queries(self::FILTRES));

        $commandeModel = new Commande($this->db);
        $total = $commandeModel->compter($filtres, $userId);
        $nombreDePages = $this->nombreDePages($total, self::PAR_PAGE);
        $page = $this->pageDemandee($nombreDePages);

        $this->app->render($vue, [
            'commandes' => $commandeModel->lister($filtres, $userId, ($page - 1) * self::PAR_PAGE, self::PAR_PAGE),
            'total' => $total,
            'page' => $page,
            'nombreDePages' => $nombreDePages,
            'filtres' => $filtres,
        ]);
    }

    private function afficherDetail(Commande $commande, User $lecteur, string $erreur, int $status): void
    {
        $this->renderWithStatus('boutique/commande', [
            'commande' => $commande,
            'lignes' => $commande->lignes(),
            'historique' => $commande->historique(),
            'estAdmin' => $lecteur->isAdmin(),
            // Boutons affichés selon les droits (le serveur re-vérifie à chaque action)
            'peutAnnuler' => $commande->peutEtreAnnuleePar($lecteur) && $lecteur->isClient(),
            'statutsSuivants' => $lecteur->isAdmin() ? $commande->statutsSuivants() : [],
            'erreur' => $erreur,
        ], $status);
    }

    private function afficherFormulaire(User $user, string $adresse, array $erreurs, int $status): void
    {
        $lignes = (new PanierLigne($this->db))->lignesDe($user->id);

        $this->renderWithStatus('boutique/commande_form', [
            'lignes' => $lignes,
            'total' => PanierLigne::total($lignes),
            'adresse' => $adresse,
            'erreurs' => $erreurs,
        ], $status);
    }

    private function apiListe(?int $userId): void
    {
        $filtres = $this->sansDatesInvalides($this->queries(self::FILTRES));
        $commandeModel = new Commande($this->db);
        $total = $commandeModel->compter($filtres, $userId);
        $nombreDePages = $this->nombreDePages($total, self::PAR_PAGE);
        $page = $this->pageDemandee($nombreDePages);

        $commandes = [];
        foreach ($commandeModel->lister($filtres, $userId, ($page - 1) * self::PAR_PAGE, self::PAR_PAGE) as $commande) {
            $commandes[] = $this->versJson($commande);
        }

        $this->app->json(['commandes' => $commandes, 'total' => $total, 'page' => $page, 'pages' => $nombreDePages]);
    }

    private function versJson(Commande $commande): array
    {
        return [
            'id' => $commande->id,
            'statut' => $commande->statut,
            'total' => $commande->total,
            'cree_le' => $commande->cree_le,
        ];
    }
}
