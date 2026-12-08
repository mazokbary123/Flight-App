<?php

declare(strict_types=1);

namespace App\Controller\Boutique;

use App\Controller\BaseController;
use flight\database\SimplePdo;
use flight\Engine;

class TableauBordController extends BaseController
{
    private SimplePdo $db;

    private const PERIODES = [7, 30, 90, 0];

    public function __construct(Engine $app, SimplePdo $db)
    {
        parent::__construct($app);
        $this->db = $db;
    }

    public function index(): void
    {
        $periode = (int) $this->query('periode');
        if (!in_array($periode, self::PERIODES, true)) {
            $periode = 30;
        }

        $filtreDateSql = $periode > 0
            ? "AND commande.cree_le >= datetime('now', '-" . $periode . " days')"
            : '';

        $indicateurs = [
            'produits_actifs' => (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM produit WHERE supprime_le IS NULL'
            ),
            'produits_corbeille' => (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM produit WHERE supprime_le IS NOT NULL'
            ),
            'commandes' => (int) $this->db->fetchField(
                "SELECT COUNT(*) FROM commande WHERE 1=1 $filtreDateSql"
            ),
            'chiffre_affaires' => (int) $this->db->fetchField(
                "SELECT COALESCE(SUM(total), 0) FROM commande WHERE statut != 'annulee' $filtreDateSql"
            ),
            'clients' => (int) $this->db->fetchField(
                "SELECT COUNT(*) FROM user WHERE role = 'client'"
            ),
        ];

        $commandesParStatut = $this->db->fetchAll(
            "SELECT statut, COUNT(*) AS nombre FROM commande WHERE 1=1 $filtreDateSql GROUP BY statut ORDER BY statut"
        );

        $alertes = [
            'stock_bas' => $this->db->fetchAll(
                'SELECT id, nom, stock FROM produit WHERE supprime_le IS NULL AND stock > 0 AND stock <= 5 ORDER BY stock ASC, nom ASC LIMIT 10'
            ),
            'rupture' => (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM produit WHERE supprime_le IS NULL AND stock = 0'
            ),
            'en_attente' => (int) $this->db->fetchField(
                "SELECT COUNT(*) FROM commande WHERE statut = 'en_attente'"
            ),
        ];

        $commandesRecentes = $this->db->fetchAll(
            "SELECT commande.id, commande.statut, commande.total, commande.cree_le, user.email AS client_email
             FROM commande
             INNER JOIN user ON user.id = commande.user_id
             ORDER BY commande.cree_le DESC, commande.id DESC
             LIMIT 5"
        );

        $ventesParJour = [];
        if ($periode > 0) {
            $ventesParJour = $this->db->fetchAll(
                "SELECT DATE(cree_le) AS jour, COUNT(*) AS nombre, COALESCE(SUM(total), 0) AS total
                 FROM commande
                 WHERE statut != 'annulee' AND cree_le >= datetime('now', '-" . $periode . " days')
                 GROUP BY DATE(cree_le)
                 ORDER BY jour ASC"
            );
        }

        $this->app->render('admin/tableau_de_bord', [
            'indicateurs' => $indicateurs,
            'commandesParStatut' => $commandesParStatut,
            'alertes' => $alertes,
            'commandesRecentes' => $commandesRecentes,
            'ventesParJour' => $ventesParJour,
            'periode' => $periode,
            'periodes' => self::PERIODES,
        ]);
    }

      public function indox() : void
        {
             $periode = (int) $this->query('periode');
        if (!in_array($periode, self::PERIODES, true)) {
            $periode = 30;
        }

        $filtreDateSql = $periode > 0
            ? "AND commande.cree_le >= datetime('now', '-" . $periode . " days')"
            : '';

        $indicateurs = [
            'produits_actifs' => (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM produit WHERE supprime_le IS NULL'
            ),
            'produits_corbeille' => (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM produit WHERE supprime_le IS NOT NULL'
            ),
            'commandes' => (int) $this->db->fetchField(
                "SELECT COUNT(*) FROM commande WHERE 1=1 $filtreDateSql"
            ),
            'chiffre_affaires' => (int) $this->db->fetchField(
                "SELECT COALESCE(SUM(total), 0) FROM commande WHERE statut != 'annulee' $filtreDateSql"
            ),
            'clients' => (int) $this->db->fetchField(
                "SELECT COUNT(*) FROM user WHERE role = 'client'"
            ),
        ];

        $commandesParStatut = $this->db->fetchAll(
            "SELECT statut, COUNT(*) AS nombre FROM commande WHERE 1=1 $filtreDateSql GROUP BY statut ORDER BY statut"
        );

        $alertes = [
            'stock_bas' => $this->db->fetchAll(
                'SELECT id, nom, stock FROM produit WHERE supprime_le IS NULL AND stock > 0 AND stock <= 5 ORDER BY stock ASC, nom ASC LIMIT 10'
            ),
            'rupture' => (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM produit WHERE supprime_le IS NULL AND stock = 0'
            ),
            'en_attente' => (int) $this->db->fetchField(
                "SELECT COUNT(*) FROM commande WHERE statut = 'en_attente'"
            ),
        ];

        $commandesRecentes = $this->db->fetchAll(
            "SELECT commande.id, commande.statut, commande.total, commande.cree_le, user.email AS client_email
             FROM commande
             INNER JOIN user ON user.id = commande.user_id
             ORDER BY commande.cree_le DESC, commande.id DESC
             LIMIT 5"
        );

        $ventesParJour = [];
        if ($periode > 0) {
            $ventesParJour = $this->db->fetchAll(
                "SELECT DATE(cree_le) AS jour, COUNT(*) AS nombre, COALESCE(SUM(total), 0) AS total
                 FROM commande
                 WHERE statut != 'annulee' AND cree_le >= datetime('now', '-" . $periode . " days')
                 GROUP BY DATE(cree_le)
                 ORDER BY jour ASC"
            );
        }
            $this->app->render('gestionnaire/dashboard', [
                'indicateurs' => $indicateurs,
                'commandesParStatut' => $commandesParStatut,
                'alertes' => $alertes,
                'commandesRecentes' => $commandesRecentes,
                'ventesParJour' => $ventesParJour,
                'periode' => $periode,
                'periodes' => self::PERIODES,
            ]);
        }
    }


