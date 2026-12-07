<?php

declare(strict_types=1);

namespace App\Controller\Boutique;

use App\Controller\BaseController;
use App\Model\Boutique\Categorie;
use App\Model\Boutique\PanierLigne;
use App\Model\Boutique\Produit;
use App\Utils\Auth;
use App\Utils\BoutiqueValidator;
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

    public function __construct(Engine $app, SimplePdo $db, Auth $auth)
    {
        parent::__construct($app);
        $this->db = $db;
        $this->auth = $auth;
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
        $this->app->redirect('/produits/' . $produit->id);
    }

    /** POST /admin/produits/@id/supprimer */
    public function supprimer(string $id): void
    {
        $produit = new Produit($this->db);
        if (!$produit->trouver((int) $id)) {
            $this->notFound('Ce produit n\'existe pas.');
            return;
        }

        if ($produit->estDejaCommande()) {
            $erreurs = ['general' => 'Ce produit figure dans des commandes : il ne peut pas être supprimé. Mettez son stock à 0 pour arrêter sa vente.'];
            $this->afficherFormulaire($produit, $this->valeursDe($produit), $erreurs, 409);
            return;
        }

        $produit->supprimer();
        $this->app->redirect('/admin/produits');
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
