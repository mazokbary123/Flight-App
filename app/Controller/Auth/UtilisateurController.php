<?php

declare(strict_types=1);

namespace App\Controller\Auth;

use App\Controller\BaseController;
use App\Model\Auth\User;
use App\Model\Boutique\JournalAction;
use App\Utils\Auth;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * Page « Autorisations » (admin) : liste des comptes et changement de rôle client / gestionnaire / administrateur.
 */
class UtilisateurController extends BaseController
{
    private const PAR_PAGE = 20;

    // Filtres de la liste : /admin/utilisateurs?q=gmail&role=admin&tri=date&ordre=desc
    private const FILTRES = ['q', 'role', 'tri', 'ordre'];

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

    /** GET /admin/utilisateurs */
    public function liste(): void
    {
        $this->afficherListe([], 200);
    }

    /** POST /admin/utilisateurs/@id/role */
    public function changerRole(string $id): void
    {
        $admin = $this->auth->user();
        $compte = new User($this->db);
        if ($admin === null || !$compte->findById((int) $id)) {
            $this->notFound('Ce compte n\'existe pas.');
            return;
        }

        $role = $this->input('role');
        if ($compte->id === $admin->id) {
            // Un admin ne peut pas se retirer ses propres droits par erreur
            $this->afficherListe([$compte->id => 'Vous ne pouvez pas modifier votre propre rôle.'], 422);
            return;
        }
        if (!isset(User::ROLES[$role])) {
            $this->afficherListe([$compte->id => 'Choisissez un rôle dans la liste.'], 422);
            return;
        }

        $ancien = $compte->role;
        $compte->changerRole($role);
        if ($role !== $ancien) {
            $detail = $compte->email . ' : ' . User::ROLES[$ancien] . ' → ' . User::ROLES[$role];
            (new JournalAction($this->db))->enregistrer('user', $compte->id, 'changement_role', $admin->id, $detail);
        }
        $this->flash->succes('Rôle de ' . $compte->email . ' : ' . User::ROLES[$role] . '.');

        // Retour sur la même liste (mêmes filtres, même page)
        $filtres = array_filter($this->queries(array_merge(self::FILTRES, ['page'])));
        $this->app->redirect('/admin/utilisateurs?' . http_build_query($filtres));
    }

    /** $erreurs : [id du compte => message] */
    private function afficherListe(array $erreurs, int $status): void
    {
        $filtres = $this->queries(self::FILTRES);

        $userModel = new User($this->db);
        $total = $userModel->compter($filtres);
        $nombreDePages = $this->nombreDePages($total, self::PAR_PAGE);
        $page = $this->pageDemandee($nombreDePages);

        $this->renderWithStatus('admin/utilisateurs', [
            'comptes' => $userModel->lister($filtres, ($page - 1) * self::PAR_PAGE, self::PAR_PAGE),
            'total' => $total,
            'page' => $page,
            'nombreDePages' => $nombreDePages,
            'filtres' => $filtres,
            'moi' => $this->auth->user(),
            'erreurs' => $erreurs,
        ], $status);
    }
}
