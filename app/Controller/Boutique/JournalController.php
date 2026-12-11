<?php

declare(strict_types=1);

namespace App\Controller\Boutique;

use App\Controller\BaseController;
use App\Model\Boutique\JournalAction;
use flight\database\SimplePdo;
use flight\Engine;

/** Admin : journal des actions sensibles. */
class JournalController extends BaseController
{
    private const PAR_PAGE = 20;

    // Filtres : /admin/journal?action=suppression&q=admin@...&du=2026-12-01&au=2026-12-31
    private const FILTRES = ['action', 'q', 'du', 'au'];

    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        parent::__construct($app);
        $this->db = $db;
    }

    /** GET /admin/journal */
    public function liste(): void
    {
        $filtres = $this->sansDatesInvalides($this->queries(self::FILTRES));

        $journal = new JournalAction($this->db);
        $total = $journal->compter($filtres);
        $nombreDePages = $this->nombreDePages($total, self::PAR_PAGE);
        $page = $this->pageDemandee($nombreDePages);

        $this->app->render('admin/journal', [
            'lignes' => $journal->lister($filtres, ($page - 1) * self::PAR_PAGE, self::PAR_PAGE),
            'total' => $total,
            'page' => $page,
            'nombreDePages' => $nombreDePages,
            'filtres' => $filtres,
        ]);
    }
}
