<?php

declare(strict_types=1);

namespace App\Controller\Boutique;

use App\Controller\BaseController;
use App\Model\Auth\User;
use App\Model\Boutique\Commande;
use App\Model\Boutique\CommandeException;
use App\Model\Boutique\PanierLigne;
use App\Utils\Auth;
use App\Utils\BoutiqueValidator;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;


class CommandeController extends BaseController
{
    private const PAR_PAGE = 10;

    // Filtres de la liste : /commandes?statut=livree&q=client@...&tri=total&ordre=asc
    private const FILTRES = ['q', 'statut', 'du', 'au', 'tri', 'ordre'];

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

        $adresse = trim($this->input('adresse'));
        $erreurs = BoutiqueValidator::verifierAdresse($adresse);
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

        $commande->changerStatut('annulee', $user->id);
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
        $filtres = $this->filtres();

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

    /** Filtres de l'adresse ; une date mal écrite (« 2026-13-45 », « abc ») est ignorée. */
    private function filtres(): array
    {
        $filtres = $this->queries(self::FILTRES);
        foreach (['du', 'au'] as $cle) {
            $morceaux = explode('-', $filtres[$cle]);
            $valide = preg_match('/^\d{4}-\d{2}-\d{2}$/', $filtres[$cle]) === 1
                && checkdate((int) $morceaux[1], (int) $morceaux[2], (int) $morceaux[0]);
            if (!$valide) {
                $filtres[$cle] = '';
            }
        }

        return $filtres;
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
        $filtres = $this->filtres();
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
