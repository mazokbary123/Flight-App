<?php

declare(strict_types=1);

namespace App\Controller\Boutique;

use App\Controller\BaseController;
use App\Model\Boutique\Produit;
use App\Utils\Auth;
use flight\database\SimplePdo;
use flight\Engine;

class AccueilController extends BaseController
{
    private SimplePdo $db;
    private Auth $auth;

    public function __construct(Engine $app, SimplePdo $db, Auth $auth)
    {
        parent::__construct($app);
        $this->db = $db;
        $this->auth = $auth;
    }

    /** GET / : page d'accueil (un visiteur non connecté est envoyé vers /login) */
    public function index(): void
    {
        $this->app->render('home', [
            'user' => $this->auth->user(),
            'nouveautes' => (new Produit($this->db))->nouveautes(4),
        ]);
    }
}
