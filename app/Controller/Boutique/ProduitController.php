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

    // ===================== ADMIN =====================

    /** GET /admin/produits : tableau des produits */
    public function adminListe(): void
    {
        $this->afficherListe('admin/produits');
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
}
