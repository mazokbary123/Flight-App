<?php

declare(strict_types=1);

namespace App\Controller\Boutique;

use App\Controller\BaseController;
use App\Model\Boutique\Categorie;
use App\Model\Boutique\Produit;
use flight\database\SimplePdo;
use flight\Engine;


class ProduitController extends BaseController
{
    private const PAR_PAGE = 12;

    // Filtres de la liste, lus dans l'adresse : /produits?q=robe&categorie=1&dispo=1&tri=prix&ordre=desc
    private const FILTRES = ['q', 'categorie', 'dispo', 'tri', 'ordre'];

    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        parent::__construct($app);
        $this->db = $db;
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
        $produit = new Produit($this->db);
        if (!$produit->trouver((int) $id)) {
            $this->notFound('Ce produit n\'existe pas.');
            return;
        }

        $this->app->render('boutique/produit', [
            'produit' => $produit,
            'similaires' => $produit->similaires(4),
            // Filtres + page de la liste d'où l'on vient : le lien « Retour » les garde
            'retour' => $this->queries(array_merge(self::FILTRES, ['page'])),
        ]);
    }

    // ===================== ADMIN =====================

    /** GET /admin/produits : tableau des produits */
    public function adminListe(): void
    {
        $this->afficherListe('admin/produits');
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
