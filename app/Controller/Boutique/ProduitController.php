<?php

declare(strict_types=1);

namespace App\Controller\Boutique;

use App\Controller\BaseController;
use App\Model\Boutique\Categorie;
use App\Model\Boutique\JournalAction;
use App\Model\Boutique\PanierLigne;
use App\Model\Boutique\Produit;
use App\Utils\Auth;
use App\Utils\BoutiqueValidator;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;


class ProduitController extends BaseController
{
    private const PAR_PAGE = 12;

    // Filtres de la liste, lus dans l'adresse : /produits?q=robe&categorie=1&dispo=1&tri=prix&ordre=desc
    private const FILTRES = ['q', 'categorie', 'dispo', 'tri', 'ordre'];

    // Champs du formulaire produit
    private const CHAMPS = ['nom', 'categorie_id', 'prix', 'stock', 'description'];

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

    /** GET /produits : le catalogue */
    public function catalogue(): void
    {
        $this->afficherListe('boutique/catalogue');
    }

    /** GET /produits/@id : la fiche d'un produit */
    public function fiche(string $id): void
    {
        $this->afficherFiche((int) $id, [], '1', 200);
    }

    /** POST /produits/@id/panier */
    public function ajouterAuPanier(string $id): void
    {
        $user = $this->auth->user();
        $produit = new Produit($this->db);
        if ($user === null || !$produit->trouver((int) $id)) {
            $this->notFound('Ce produit n\'existe pas.');
            return;
        }

        // On ne peut pas dépasser le stock, en comptant ce qui est déjà dans le panier
        $panier = new PanierLigne($this->db);
        $dejaAuPanier = $panier->quantiteDe($user->id, $produit->id);
        $disponible = $produit->stock - $dejaAuPanier;

        $quantite = $this->input('quantite');
        $erreurs = BoutiqueValidator::verifierQuantite($quantite, $disponible);
        if ($erreurs !== []) {
            $this->afficherFiche($produit->id, $erreurs, $quantite, 422);
            return;
        }

        $panier->definirQuantite($user->id, $produit->id, $dejaAuPanier + (int) $quantite);
        $this->flash->succes('« ' . $produit->nom . ' » ajouté au panier.');
        $this->app->redirect('/panier');
    }

    // ===================== ADMIN (CRUD) =====================

    /** GET /admin/produits : tableau des produits */
    public function adminListe(): void
    {
        $this->afficherListe('admin/produits');
    }

    /** GET /admin/produits/nouveau : formulaire vide (stock 0 par défaut) */
    public function formulaireCreation(): void
    {
        $valeurs = ['nom' => '', 'categorie_id' => '', 'prix' => '', 'stock' => '0', 'description' => ''];
        $this->afficherFormulaire(null, $valeurs, [], 200);
    }

    /** POST /admin/produits : créer */
    public function creer(): void
    {
        $saisie = $this->inputs(self::CHAMPS);
        $erreurs = $this->verifier($saisie, 0);
        if ($erreurs !== []) {
            $this->afficherFormulaire(null, $saisie, $erreurs, 422);
            return;
        }

        $produit = new Produit($this->db);
        $produit->creer($this->nettoyer($saisie));
        $this->flash->succes('Produit « ' . $produit->nom . ' » créé.');
        $this->app->redirect('/produits/' . $produit->id);
    }

    /** GET /admin/produits/@id/modifier : formulaire pré-rempli */
    public function formulaireModification(string $id): void
    {
        $produit = new Produit($this->db);
        if (!$produit->trouver((int) $id)) {
            $this->notFound('Ce produit n\'existe pas.');
            return;
        }

        $this->afficherFormulaire($produit, $this->valeursDe($produit), [], 200);
    }

    /** POST /admin/produits/@id : enregistrer les modifications */
    public function modifier(string $id): void
    {
        $produit = new Produit($this->db);
        if (!$produit->trouver((int) $id)) {
            $this->notFound('Ce produit n\'existe pas.');
            return;
        }

        $saisie = $this->inputs(self::CHAMPS);
        $erreurs = $this->verifier($saisie, $produit->id);
        if ($erreurs !== []) {
            $this->afficherFormulaire($produit, $saisie, $erreurs, 422);
            return;
        }

        $produit->modifier($this->nettoyer($saisie));
        $this->flash->succes('Modifications de « ' . $produit->nom . ' » enregistrées.');
        $this->app->redirect('/produits/' . $produit->id);
    }

    /** POST /admin/produits/@id/supprimer : suppression logique (le produit part en corbeille) */
    public function supprimer(string $id): void
    {
        $admin = $this->auth->user();
        $produit = new Produit($this->db);
        if ($admin === null || !$produit->trouver((int) $id)) {
            $this->notFound('Ce produit n\'existe pas.');
            return;
        }

        $produit->supprimer();
        (new JournalAction($this->db))->enregistrer('produit', $produit->id, 'suppression', $admin->id, $produit->nom);
        $this->flash->succes('« ' . $produit->nom . ' » placé dans la corbeille.');
        $this->app->redirect('/admin/produits');
    }

    // ===================== CORBEILLE (besoin 7) =====================

    private const CORBEILLE_PAR_PAGE = 12;

    /** GET /admin/corbeille */
    public function corbeille(): void
    {
        $this->afficherCorbeille('', 200);
    }

    /** POST /admin/produits/@id/restaurer */
    public function restaurer(string $id): void
    {
        $admin = $this->auth->user();
        $produit = new Produit($this->db);
        if ($admin === null || !$produit->trouverSupprime((int) $id)) {
            $this->notFound('Ce produit n\'existe pas dans la corbeille.');
            return;
        }

        // Pendant ce temps, un autre produit a pu prendre le même nom
        if ((new Produit($this->db))->nomExiste($produit->nom, $produit->id)) {
            $this->afficherCorbeille('Un autre produit s\'appelle déjà « ' . $produit->nom
                . ' » : renommez-le avant de restaurer celui-ci.', 409);
            return;
        }

        $produit->restaurer();
        (new JournalAction($this->db))->enregistrer('produit', $produit->id, 'restauration', $admin->id, $produit->nom);
        $this->flash->succes('« ' . $produit->nom . ' » restauré : il est de nouveau dans le catalogue.');
        $this->app->redirect('/admin/produits');
    }

    /** POST /admin/produits/@id/supprimer-definitivement */
    public function supprimerDefinitivement(string $id): void
    {
        $admin = $this->auth->user();
        $produit = new Produit($this->db);
        if ($admin === null || !$produit->trouverSupprime((int) $id)) {
            $this->notFound('Ce produit n\'existe pas dans la corbeille.');
            return;
        }

        if ($produit->estDejaCommande()) {
            $this->afficherCorbeille('Ce produit figure dans des commandes : il ne peut pas être supprimé définitivement.', 409);
            return;
        }

        $nom = $produit->nom;
        $produit->supprimerDefinitivement();
        (new JournalAction($this->db))->enregistrer('produit', (int) $id, 'suppression_definitive', $admin->id, $nom);
        $this->flash->succes('« ' . $nom . ' » supprimé définitivement.');
        $this->app->redirect('/admin/corbeille');
    }

    // ===================== API JSON =====================

    /** GET /api/produits */
    public function apiListe(): void
    {
        $filtres = $this->queries(self::FILTRES);
        $produitModel = new Produit($this->db);
        $total = $produitModel->compter($filtres);
        $nombreDePages = $this->nombreDePages($total, self::PAR_PAGE);
        $page = $this->pageDemandee($nombreDePages);

        $produits = [];
        foreach ($produitModel->lister($filtres, ($page - 1) * self::PAR_PAGE, self::PAR_PAGE) as $produit) {
            $produits[] = $this->versJson($produit);
        }

        $this->app->json(['produits' => $produits, 'total' => $total, 'page' => $page, 'pages' => $nombreDePages]);
    }

    /** GET /api/produits/@id */
    public function apiFiche(string $id): void
    {
        $produit = new Produit($this->db);
        if (!$produit->trouver((int) $id)) {
            $this->app->json(['erreur' => 'Produit introuvable.'], 404);
            return;
        }

        $this->app->json($this->versJson($produit));
    }

    // ===================== OUTILS =====================

    /** Liste paginée (catalogue client ou tableau admin : mêmes données, vue différente). */
    private function afficherListe(string $vue): void
    {
        $filtres = $this->queries(self::FILTRES);

        $produitModel = new Produit($this->db);
        $total = $produitModel->compter($filtres);
        $nombreDePages = $this->nombreDePages($total, self::PAR_PAGE);
        $page = $this->pageDemandee($nombreDePages);

        $this->app->render($vue, [
            'produits' => $produitModel->lister($filtres, ($page - 1) * self::PAR_PAGE, self::PAR_PAGE),
            'total' => $total,
            'page' => $page,
            'nombreDePages' => $nombreDePages,
            'filtres' => $filtres,
            'categories' => (new Categorie($this->db))->lister(),
        ]);
    }

    private function afficherCorbeille(string $erreur, int $status): void
    {
        $produitModel = new Produit($this->db);
        $total = $produitModel->compterCorbeille();
        $nombreDePages = $this->nombreDePages($total, self::CORBEILLE_PAR_PAGE);
        $page = $this->pageDemandee($nombreDePages);

        $this->renderWithStatus('admin/corbeille', [
            'produits' => $produitModel->listerCorbeille(($page - 1) * self::CORBEILLE_PAR_PAGE, self::CORBEILLE_PAR_PAGE),
            'total' => $total,
            'page' => $page,
            'nombreDePages' => $nombreDePages,
            'erreur' => $erreur,
        ], $status);
    }

    private function afficherFiche(int $id, array $erreurs, string $quantite, int $status): void
    {
        $produit = new Produit($this->db);
        if (!$produit->trouver($id)) {
            $this->notFound('Ce produit n\'existe pas.');
            return;
        }

        $user = $this->auth->user();
        $dansPanier = $user === null ? 0 : (new PanierLigne($this->db))->quantiteDe($user->id, $id);

        $this->renderWithStatus('boutique/produit', [
            'produit' => $produit,
            'similaires' => $produit->similaires(4),
            'dansPanier' => $dansPanier,
            'erreurs' => $erreurs,
            'quantite' => $quantite,
            // Filtres + page de la liste d'où l'on vient : le lien « Retour » les garde
            'retour' => $this->queries(array_merge(self::FILTRES, ['page'])),
        ], $status);
    }

    private function afficherFormulaire(?Produit $produit, array $valeurs, array $erreurs, int $status): void
    {
        $this->renderWithStatus('admin/produit_form', [
            'produit' => $produit, // null = création
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'categories' => (new Categorie($this->db))->lister(),
        ], $status);
    }

    private function verifier(array $saisie, int $produitId): array
    {
        $categories = (new Categorie($this->db))->lister();
        $erreurs = BoutiqueValidator::verifierProduit($saisie, $categories);

        // Deux produits ne peuvent pas avoir le même nom (évite aussi un doublon en cas de double clic)
        if (!isset($erreurs['nom']) && (new Produit($this->db))->nomExiste(trim($saisie['nom']), $produitId)) {
            $erreurs['nom'] = 'Un produit porte déjà ce nom.';
        }

        return $erreurs;
    }

    /** Valeurs actuelles d'un produit, pour pré-remplir le formulaire. */
    private function valeursDe(Produit $produit): array
    {
        return [
            'nom' => $produit->nom,
            'categorie_id' => (string) $produit->categorie_id,
            'prix' => (string) $produit->prix,
            'stock' => (string) $produit->stock,
            'description' => $produit->description,
        ];
    }

    /** Saisie vérifiée => valeurs à enregistrer (texte nettoyé, nombres en entiers). */
    private function nettoyer(array $saisie): array
    {
        return [
            'nom' => trim($saisie['nom']),
            'categorie_id' => (int) $saisie['categorie_id'],
            'prix' => (int) $saisie['prix'],
            'stock' => (int) $saisie['stock'],
            'description' => trim($saisie['description']),
        ];
    }

    /** Champs publics d'un produit pour l'API (jamais de donnée interne). */
    private function versJson(Produit $produit): array
    {
        return [
            'id' => (int) $produit->id,
            'nom' => $produit->nom,
            'categorie' => $produit->categorie_nom,
            'prix' => (int) $produit->prix,
            'stock' => (int) $produit->stock,
            'description' => $produit->description,
        ];
    }
}
