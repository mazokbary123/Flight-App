<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Auth\User;
use App\Model\Boutique\Categorie;
use App\Model\Boutique\Commande;
use App\Model\Boutique\JournalAction;
use App\Model\Boutique\PanierLigne;
use App\Model\Boutique\Produit;
use App\Utils\Traducteur;
use App\Utils\ViewFactory;
use flight\database\SimplePdo;
use flight\template\View;
use PHPUnit\Framework\TestCase;

/**
 * Affiche chaque vue HTML + PHP avec des données d'exemple :
 * aucune erreur, données échappées, éléments attendus présents.
 * (PHPStan n'analyse pas app/views/ : ce test le remplace.)
 */
class ViewsTest extends TestCase
{
    private const XSS = '<script>alert(1)</script>';

    /** @var View */
    private $view;

    /** @var SimplePdo */
    private $db;

    private Traducteur $traducteur;

    protected function setUp(): void
    {
        $this->traducteur = new Traducteur(dirname(__DIR__, 2) . '/app/lang');
        $this->view = ViewFactory::configure(new View(dirname(__DIR__, 2) . '/app/views'), '/', 'nonce-123', 'test', $this->traducteur);
        $this->view->set(['csrf_token' => 'csrf-abc', 'current_user' => null]);

        $this->db = TestDatabase::create();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function render(string $template, array $data): string
    {
        $html = $this->view->fetch($template, $data);

        $this->assertStringStartsWith('<!DOCTYPE html>', ltrim($html));
        $this->assertStringContainsString('</html>', $html);
        $this->assertStringNotContainsString(self::XSS, $html, 'Toute donnée affichée doit passer par $e()');
        $this->assertStringContainsString('nonce="nonce-123"', $html);

        return $html;
    }

    public function testLoginShowsErrorAndKeepsEmail(): void
    {
        $html = $this->render('auth/login', ['error' => self::XSS, 'old' => ['email' => self::XSS]]);

        $this->assertStringContainsString('<title>Connexion · Flight-App</title>', $html);
        $this->assertStringContainsString('name="_csrf" value="csrf-abc"', $html);
        $this->assertStringContainsString('<p class="alert-error" role="alert"><strong>Erreur :</strong> &lt;script&gt;alert(1)&lt;/script&gt;</p>', $html);
        $this->assertStringContainsString('action="/login"', $html);
        $this->assertStringContainsString('href="/forgot-password"', $html);
    }

    public function testRegisterLinksErrorToField(): void
    {
        $html = $this->render('auth/register', [
            'errors' => ['email' => 'Adresse invalide.'],
            'old' => ['email' => 'bob@example.com'],
        ]);

        $this->assertStringContainsString('value="bob@example.com"', $html);
        $this->assertStringContainsString('aria-invalid="true" aria-describedby="email-error"', $html);
        $this->assertStringContainsString('<span class="error" id="email-error">Adresse invalide.</span>', $html);
        $this->assertStringContainsString('id="password-hint"', $html, 'Aide affichée quand il n\'y a pas d\'erreur');
    }

    public function testForgotPasswordAsksOnlyForTheAddress(): void
    {
        $html = $this->render('auth/forgot_password', ['errors' => [], 'old' => ['email' => self::XSS]]);
        $this->assertStringContainsString('action="/forgot-password"', $html);
        $this->assertStringNotContainsString('type="password"', $html);

        $html = $this->render('auth/reset_password', ['errors' => [], 'jeton' => self::XSS]);
        $this->assertStringContainsString('action="/reset-password"', $html);
        $this->assertStringContainsString('name="password_confirmation"', $html);
        $this->assertStringContainsString('name="jeton"', $html);
    }

    public function testUnverifiedClientIsTold(): void
    {
        $client = $this->client();
        $this->view->set(['current_user' => $client]);
        $data = ['user' => $client, 'erreurs' => [], 'saisie' => ['nom' => '', 'email' => $client->email]];

        $html = $this->render('account/index', $data);
        $this->assertStringContainsString('Adresse non vérifiée', $html);
        $this->assertStringContainsString('action="/account/renvoyer-lien"', $html);
        $this->assertStringContainsString('class="alert-info"', $html);

        $client->confirmerEmail($client->email);
        $html = $this->render('account/index', $data);
        $this->assertStringContainsString('Adresse vérifiée', $html);
        $this->assertStringNotContainsString('renvoyer-lien', $html);
        $this->assertStringNotContainsString('class="alert-info"', $html);

        $client->demanderNouvelEmail('nouvelle@example.com');
        $html = $this->render('account/index', $data);
        $this->assertStringContainsString('nouvelle@example.com', $html);
        $this->assertStringContainsString('Votre adresse actuelle reste utilisée', $html);
    }

    public function testJournal(): void
    {
        $admin = $this->admin();
        $this->view->set(['current_user' => $admin]);
        $filtres = ['action' => 'suppression', 'q' => self::XSS, 'du' => '', 'au' => ''];
        $vide = $this->render('admin/journal', ['lignes' => [], 'total' => 0, 'page' => 1, 'nombreDePages' => 1, 'filtres' => $filtres]);
        $this->assertStringContainsString('Aucune action à afficher.', $vide);
        $this->assertStringContainsString('href="/admin/journal">Journal</a>', $vide);

        $journal = new JournalAction($this->db);
        $journal->enregistrer('produit', 1, 'suppression', $admin->id, self::XSS);
        $journal->connexionEchouee('bob@example.com', '10.0.0.1');
        $tout = ['action' => '', 'q' => '', 'du' => '', 'au' => ''];
        $html = $this->render('admin/journal', ['lignes' => $journal->lister($tout, 0, 20), 'total' => 2, 'page' => 1, 'nombreDePages' => 1, 'filtres' => $filtres]);
        $this->assertStringContainsString('Suppression (corbeille)', $html);
        $this->assertStringContainsString('IP 10.0.0.1', $html);
    }

    public function testAccountAndHeaderForLoggedInUser(): void
    {
        $user = (new User($this->db))->register('alice@example.com', 'secret-123');
        $this->view->set(['current_user' => $user]);

        $html = $this->render('account/index', [
            'user' => $user, 'erreurs' => [], 'saisie' => ['nom' => '', 'email' => $user->email],
        ]);

        $this->assertStringContainsString('alice@example.com', $html);
        $this->assertStringContainsString('Membre depuis le ' . gmdate('d/m/Y'), $html);
        $this->assertStringContainsString('action="/logout"', $html);
    }

    public function testAccountGroupsProfileSettingsOnOnePage(): void
    {
        $user = (new User($this->db))->register('alice@example.com', 'secret-123');
        $user->modifierPreferences('mg', false);
        $this->view->set(['current_user' => $user]);

        $html = $this->render('account/index', [
            'user' => $user,
            'erreurs' => ['email' => self::XSS, 'ancien_mot_de_passe' => self::XSS],
            'saisie' => ['nom' => self::XSS, 'email' => self::XSS],
        ]);

        $this->assertStringContainsString('action="/account/profil"', $html);
        $this->assertStringContainsString('action="/account/mot-de-passe"', $html);
        $this->assertStringContainsString('action="/account/preferences"', $html);
        $this->assertStringContainsString('<option value="mg" selected>', $html);
        $this->assertStringNotContainsString('name="notifications" value="1" checked', $html);
        $this->assertStringNotContainsString('name="role"', $html, 'le rôle ne se modifie pas depuis le profil');
    }

    public function testGuestHeaderHasNoLogout(): void
    {
        $html = $this->render('auth/login', ['error' => null, 'old' => ['email' => '']]);

        $this->assertStringNotContainsString('/logout', $html);
    }

    public function testWelcome(): void
    {
        $this->render('welcome', ['message' => self::XSS, 'env' => 'test', 'debug' => true]);
    }

    public function testMenuDependsOnRole(): void
    {
        $client = $this->client();
        $this->view->set(['current_user' => $client]);
        $home = $this->render('home', ['user' => $client, 'nouveautes' => (new Produit($this->db))->nouveautes(4)]);
        $this->assertStringContainsString('href="/produits"', $home);
        $this->assertStringNotContainsString('/admin/', $home);

        $admin = $this->admin();
        $this->view->set(['current_user' => $admin]);
        $home = $this->render('home', ['user' => $admin, 'nouveautes' => []]);
        $this->assertStringContainsString('href="/admin/utilisateurs"', $home);
        $this->assertStringContainsString('href="/admin/corbeille"', $home);
        $this->assertStringContainsString('href="/admin/tableau-de-bord"', $home);

        // Menu admin : pas de liens client (Catalogue, Panier, Mes commandes)
        $page = $this->render('errors/403', []);
        $this->assertStringContainsString('href="/admin/produits">Produits</a>', $page);
        $this->assertStringNotContainsString('>Catalogue</a>', $page);
        $this->assertStringNotContainsString('>Panier</a>', $page);
        $this->assertStringNotContainsString('>Mes commandes</a>', $page);
    }

    public function testErrorPages(): void
    {
        $this->assertStringContainsString('Page introuvable (404)', $this->render('errors/404', ['message' => self::XSS]));
        $this->assertStringContainsString('Accès refusé (403)', $this->render('errors/403', []));

        // Erreur inattendue : message simple, aucun détail technique
        $html = $this->render('errors/500', []);
        $this->assertStringContainsString('Une erreur est survenue', $html);
        $this->assertStringNotContainsString('Exception', $html);
    }

    public function testFlashMessagesAreShownWithTextNotOnlyColor(): void
    {
        $this->view->set(['messages_flash' => [
            ['type' => 'succes', 'texte' => self::XSS],
            ['type' => 'erreur', 'texte' => 'Stock insuffisant.'],
        ]]);

        // Sur la page 404 : le message de la page ne doit pas être remplacé par le message de retour
        $html = $this->render('errors/404', ['message' => 'Cette page n\'existe pas.']);

        $this->assertStringContainsString('<p class="alert-success" role="status"><strong>Succès :</strong> &lt;script&gt;', $html);
        $this->assertStringContainsString('<p class="alert-error" role="alert"><strong>Erreur :</strong> Stock insuffisant.</p>', $html);
        $this->assertStringContainsString('Cette page n&#039;existe pas.', $html);
    }

    public function testButtonsAreResetWhenComingBack(): void
    {
        $html = $this->render('auth/login', ['error' => null, 'old' => ['email' => '']]);

        $this->assertStringContainsString('src="/js/formulaires.js"', $html);
        $this->assertStringContainsString('data-envoi="Envoi…"', $html, 'indicateur de chargement');
        $this->assertStringContainsString("addEventListener('pageshow'", $this->script(), 'pas de chargement sans fin au retour');
    }

    public function testConnectionLossIsExplained(): void
    {
        $html = $this->render('auth/login', ['error' => null, 'old' => ['email' => '']]);

        $this->assertMatchesRegularExpression('#id="hors-ligne"[^>]* hidden>Vous êtes hors ligne#', $html);
        $this->assertStringContainsString('Votre saisie est conservée.', $html);
        $this->assertStringContainsString('data-reessayer="Réessayer"', $html);
        // Chaque texte lu par le script existe dans la page
        preg_match_all('/textes\.(\w+)/', $this->script(), $lus);
        foreach (array_unique($lus[1]) as $nom) {
            $this->assertStringContainsString('data-' . $nom . '="', $html);
        }
    }

    private function script(): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/public/js/formulaires.js');
    }

    // ===================== Langues =====================

    public function testPagesAreTranslated(): void
    {
        $client = $this->client();
        $this->traducteur->choisir('en');
        $this->view->set(['current_user' => $client, 'langue' => 'en']);

        $html = $this->render('home', ['user' => $client, 'nouveautes' => []]);
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('>My orders</a>', $html);
        $this->assertStringContainsString('Welcome to the shop', $html);
        $this->assertStringNotContainsString('Mes commandes', $html);
    }

    public function testUnknownLanguageOrTextStaysInFrench(): void
    {
        $this->traducteur->choisir('../config/config');
        $this->assertSame('fr', $this->traducteur->langue());

        $this->traducteur->choisir('mg');
        $this->assertSame('Harona', $this->traducteur->traduire('Panier'));
        $this->assertSame('Texte jamais traduit', $this->traducteur->traduire('Texte jamais traduit'));
        $this->assertSame('Pejy 2 amin\'ny 5', $this->traducteur->traduire('Page %d sur %d', 2, 5));
    }

    public function testEveryLanguageHasEveryText(): void
    {
        $racine = dirname(__DIR__, 2) . '/app/';
        $textes = [];
        $fichiers = array_merge(glob($racine . 'views/*.php') ?: [], glob($racine . 'views/*/*.php') ?: []);
        foreach ($fichiers as $fichier) {
            preg_match_all("/\\\$t\('((?:[^'\\\\]|\\\\.)*)'/", (string) file_get_contents($fichier), $trouves);
            foreach ($trouves[1] as $texte) {
                $textes[] = stripslashes($texte);
            }
        }
        $this->assertGreaterThan(50, count(array_unique($textes)));

        foreach (['en', 'mg'] as $langue) {
            $traductions = require $racine . 'lang/' . $langue . '.php';
            $this->assertSame([], array_values(array_diff($textes, array_keys($traductions))), 'textes sans traduction : ' . $langue);
            foreach ($traductions as $francais => $traduction) {
                $this->assertSame(substr_count($francais, '%d'), substr_count($traduction, '%d'), $francais);
            }
        }
    }

    public function testCatalogueKeepsFiltersInLinks(): void
    {
        $this->view->set(['current_user' => $this->client()]);
        $filtres = ['q' => '', 'categorie' => '1', 'dispo' => '', 'tri' => 'prix', 'ordre' => ''];
        $html = $this->render('boutique/catalogue', [
            'produits' => (new Produit($this->db))->lister($filtres, 3, 3),
            'total' => 8, 'page' => 2, 'nombreDePages' => 3,
            'filtres' => $filtres, 'categories' => (new Categorie($this->db))->lister(),
        ]);

        $this->assertStringContainsString('<option value="1" selected>', $html);
        $this->assertStringContainsString('Page 2 sur 3', $html);
        $this->assertMatchesRegularExpression('#href="/produits/\d+\?categorie=1&amp;tri=prix&amp;page=2"#', $html);
        $this->assertStringContainsString('href="/produits?categorie=1&amp;tri=prix&amp;page=1"', $html);

        $vide = ['q' => self::XSS, 'categorie' => '', 'dispo' => '', 'tri' => '', 'ordre' => ''];
        $html = $this->render('boutique/catalogue', ['produits' => [], 'total' => 0, 'page' => 1, 'nombreDePages' => 1, 'filtres' => $vide, 'categories' => []]);
        $this->assertStringContainsString('Aucun produit ne correspond à votre recherche.', $html);
    }

    public function testProduitShowsErrorAndBackLink(): void
    {
        $this->view->set(['current_user' => $this->client()]);
        $produit = new Produit($this->db);
        $produit->trouver(1);
        $html = $this->render('boutique/produit', [
            'produit' => $produit, 'similaires' => $produit->similaires(4), 'dansPanier' => 2,
            'erreurs' => ['quantite' => self::XSS], 'quantite' => self::XSS,
            'retour' => ['q' => '', 'categorie' => '1', 'page' => '2'],
        ]);

        $this->assertStringContainsString('href="/produits?categorie=1&amp;page=2">← Retour au catalogue', $html);
        $this->assertStringContainsString('Déjà 2 dans', $html);
        $this->assertStringNotContainsString('/modifier', $html, 'bouton Modifier réservé à l\'admin');
    }

    public function testPanierAndOrderPages(): void
    {
        $user = $this->client();
        $this->view->set(['current_user' => $user]);
        $panier = new PanierLigne($this->db);
        $this->assertStringContainsString('Votre panier est vide.', $this->render('boutique/panier', ['lignes' => [], 'total' => 0, 'erreurs' => [], 'saisies' => []]));

        $panier->definirQuantite($user->id, 1, 2);
        $lignes = $panier->lignesDe($user->id);
        $html = $this->render('boutique/panier', ['lignes' => $lignes, 'total' => PanierLigne::total($lignes), 'erreurs' => [1 => self::XSS], 'saisies' => [1 => '99']]);
        $this->assertStringContainsString('value="99"', $html);

        $form = $this->render('boutique/commande_form', ['lignes' => $lignes, 'total' => 1, 'adresse' => self::XSS, 'erreurs' => ['adresse' => self::XSS, 'panier' => self::XSS]]);
        $this->assertStringContainsString('data-once', $form);

        $commande = (new Commande($this->db))->passerCommande($user->id, 'Lot II A 12, Antananarivo');
        $filtres = ['q' => '', 'statut' => '', 'du' => '', 'au' => '', 'tri' => '', 'ordre' => ''];
        $liste = $this->render('boutique/commandes', [
            'commandes' => (new Commande($this->db))->lister($filtres, $user->id, 0, 10),
            'total' => 1, 'page' => 1, 'nombreDePages' => 1, 'filtres' => $filtres,
        ]);
        $this->assertStringContainsString('href="/commandes/' . $commande->id . '"', $liste);
        $this->assertStringContainsString('En attente', $liste);

        $detail = new Commande($this->db);
        $detail->trouverPour($commande->id, $user);
        $html = $this->render('boutique/commande', [
            'commande' => $detail, 'lignes' => $detail->lignes(), 'historique' => $detail->historique(),
            'estAdmin' => false, 'peutAnnuler' => true, 'statutsSuivants' => [], 'erreur' => self::XSS,
        ]);
        $this->assertStringContainsString('Annuler la commande', $html);
        $this->assertStringNotContainsString('/statut', $html);
    }

    public function testAdminPages(): void
    {
        $admin = $this->admin();
        $this->view->set(['current_user' => $admin]);
        $categories = (new Categorie($this->db))->lister();

        $filtres = ['q' => '', 'categorie' => '', 'dispo' => '', 'tri' => 'stock', 'ordre' => 'asc'];
        $html = $this->render('admin/produits', [
            'produits' => (new Produit($this->db))->lister($filtres, 0, 20), 'total' => 30, 'page' => 1, 'nombreDePages' => 2,
            'filtres' => $filtres, 'categories' => $categories,
        ]);
        $this->assertStringContainsString('Stock ▲', $html);
        $this->assertStringContainsString('<option value="bas" >Stock bas (1 - 5)</option>', $html);
        $this->assertStringContainsString('href="/admin/produits?tri=stock&amp;ordre=desc"', $html);

        $html = $this->render('admin/produit_form', [
            'produit' => null, 'categories' => $categories, 'erreurs' => ['prix' => self::XSS],
            'valeurs' => ['nom' => self::XSS, 'categorie_id' => '2', 'prix' => 'abc', 'stock' => '0', 'description' => ''],
        ]);
        $this->assertStringContainsString('<option value="2" selected>', $html);
        $this->assertStringContainsString('value="abc"', $html);
        $this->assertStringNotContainsString('/supprimer', $html, 'pas de bouton Supprimer à la création');

        $produit = new Produit($this->db);
        $produit->trouver(1);
        $html = $this->render('admin/produit_form', ['produit' => $produit, 'categories' => $categories, 'erreurs' => [], 'valeurs' => ['nom' => 'x', 'categorie_id' => '1', 'prix' => '1', 'stock' => '1', 'description' => '']]);
        $this->assertStringContainsString('action="/admin/produits/1/supprimer"', $html);

        $html = $this->render('admin/commandes', ['commandes' => [], 'total' => 0, 'page' => 1, 'nombreDePages' => 1, 'filtres' => ['q' => '', 'statut' => 'annulee', 'retard' => '', 'du' => '2026-12-01', 'au' => '', 'tri' => '', 'ordre' => '']]);
        $this->assertStringContainsString('Aucune commande', $html);

        $html = $this->render('admin/corbeille', ['produits' => [], 'total' => 0, 'page' => 1, 'nombreDePages' => 1]);
        $this->assertStringContainsString('La corbeille est vide.', $html);

        $p = new Produit($this->db);
        $p->trouver(1);
        $p->supprimer();
        $html = $this->render('admin/corbeille', [
            'produits' => (new Produit($this->db))->listerCorbeille(0, 10),
            'total' => 1, 'page' => 1, 'nombreDePages' => 1,
            'erreur' => self::XSS,
        ]);
        $this->assertStringContainsString('/restaurer', $html);
        $this->assertStringContainsString('/supprimer-definitivement', $html);
        $this->assertStringContainsString('data-confirm', $html);

        $client = $this->client();
        $filtres = ['q' => '', 'role' => '', 'tri' => '', 'ordre' => ''];
        $html = $this->render('admin/utilisateurs', [
            'comptes' => (new User($this->db))->lister($filtres, 0, 20), 'total' => 2, 'page' => 1, 'nombreDePages' => 1,
            'filtres' => $filtres, 'moi' => $admin, 'erreurs' => [$client->id => self::XSS],
        ]);
        $this->assertStringContainsString('action="/admin/utilisateurs/' . $client->id . '/role?page=1"', $html);
        $this->assertStringNotContainsString('/admin/utilisateurs/' . $admin->id . '/role', $html, 'pas de formulaire pour soi-même');
    }

    public function testTableauDeBord(): void
    {
        $admin = $this->admin();
        $this->view->set(['current_user' => $admin]);

        $html = $this->render('admin/tableau_de_bord', [
            'indicateurs' => [
                'produits_actifs' => 30,
                'produits_corbeille' => 2,
                'commandes_jour' => 1,
                'commandes' => 5,
                'chiffre_affaires' => 150000,
                'clients' => 10,
            ],
            'commandesParStatut' => [
                ['statut' => 'en_attente', 'nombre' => 3],
                ['statut' => 'livree', 'nombre' => 2],
            ],
            'alertes' => [
                'stock_bas' => 2,
                'retard' => 4,
                'rupture' => 1,
                'en_attente' => 3,
            ],
            'commandesRecentes' => [
                ['id' => 1, 'statut' => 'en_attente', 'total' => 50000, 'cree_le' => '2026-12-07 10:00:00', 'client_email' => 'alice@example.com'],
            ],
            'ventesParJour' => [
                ['jour' => '2026-12-07', 'nombre' => 2, 'total' => 50000],
            ],
            'periode' => 30,
            'periodes' => [7, 30, 90, 0],
            'du' => '2026-11-08',
        ]);

        $this->assertStringContainsString('Tableau de bord', $html);
        $this->assertStringContainsString('Commandes aujourd&#039;hui', $html);
        $this->assertStringContainsString('<progress class="barre" max="50000" value="50000">', $html, 'graphique en barres');
        $this->assertStringContainsString('href="/admin/commandes?du=2026-11-08"', $html, 'même période que la liste');
        $this->assertStringContainsString('href="/commandes/1"', $html, 'lien vers le détail de la commande');
        $this->assertStringContainsString('<button type="submit" class="button secondary">Afficher</button>', $html);
        $this->assertStringNotContainsString('onchange=', $html, 'pas de JavaScript en ligne (bloqué par la CSP)');
        $this->assertStringContainsString('30', $html);
        $this->assertStringContainsString('150 000 Ar', $html);
        $this->assertStringContainsString('Alertes', $html);
        $this->assertStringContainsString('commande(s) en attente', $html);
        $this->assertStringContainsString('rupture de stock', $html);
        // Chaque alerte : une icône, un texte et un lien vers sa liste filtrée
        $this->assertSame(4, substr_count($html, '⚠ <strong>'));
        foreach (['produits?dispo=bas&amp;tri=stock', 'produits?dispo=0', 'commandes?retard=1', 'commandes?statut=en_attente'] as $lien) {
            $this->assertStringContainsString('href="/admin/' . $lien . '"', $html);
        }
        $this->assertStringContainsString('alice@example.com', $html);
        $this->assertStringContainsString('href="/admin/produits/nouveau"', $html);
        $this->assertStringContainsString('Corbeille (2)', $html);

        $emptyHtml = $this->render('admin/tableau_de_bord', [
            'indicateurs' => ['produits_actifs' => 0, 'produits_corbeille' => 0, 'commandes_jour' => 0, 'commandes' => 0, 'chiffre_affaires' => 0, 'clients' => 0],
            'commandesParStatut' => [],
            'alertes' => ['stock_bas' => 0, 'retard' => 0, 'rupture' => 0, 'en_attente' => 0],
            'commandesRecentes' => [],
            'ventesParJour' => [],
            'periode' => 30,
            'periodes' => [7, 30, 90, 0],
            'du' => '2026-11-08',
        ]);
        $this->assertStringContainsString('Tableau de bord', $emptyHtml);
        $this->assertStringContainsString('Aucune vente sur cette période.', $emptyHtml);
        $this->assertStringNotContainsString('Alertes', $emptyHtml);
    }

    public function testGestionnaireSeesProductsAndOrdersWithoutCart(): void
    {
        $gestionnaire = $this->gestionnaire();
        $this->view->set(['current_user' => $gestionnaire]);

        $home = $this->render('home', ['user' => $gestionnaire, 'nouveautes' => []]);
        $this->assertStringContainsString('href="/produits">Catalogue</a>', $home);
        $this->assertStringContainsString('href="/commandes">Commandes</a>', $home);
        $this->assertStringNotContainsString('>Panier</a>', $home);
        $this->assertStringNotContainsString('/admin/', $home, 'pas de liens admin ni de tableau de bord');

        $produit = new Produit($this->db);
        $produit->trouver(1);
        $fiche = $this->render('boutique/produit', [
            'produit' => $produit, 'similaires' => [], 'dansPanier' => 0,
            'erreurs' => [], 'quantite' => '1', 'retour' => [],
        ]);
        $this->assertStringNotContainsString('Ajouter au panier', $fiche);
        $this->assertStringNotContainsString('/modifier', $fiche);

        $liste = $this->render('boutique/commandes', [
            'commandes' => [], 'total' => 0, 'page' => 1, 'nombreDePages' => 1,
            'filtres' => ['statut' => '', 'q' => '', 'du' => '', 'au' => '', 'tri' => '', 'ordre' => ''],
        ]);
        $this->assertStringContainsString('<h1>Toutes les commandes</h1>', $liste);
    }

    public function testSearchWaitsBeforeSending(): void
    {
        $this->view->set(['current_user' => $this->client()]);
        $filtres = ['q' => '', 'categorie' => '', 'dispo' => '', 'tri' => '', 'ordre' => ''];
        $html = $this->render('boutique/catalogue', ['produits' => [], 'total' => 0, 'page' => 1, 'nombreDePages' => 1, 'filtres' => $filtres, 'categories' => []]);

        $this->assertStringContainsString('data-recherche-auto', $html);
        $this->assertStringContainsString('}, 600);', $this->script(), 'délai de 600 ms après la dernière lettre');
        $this->assertStringContainsString('>Rechercher</button>', $html, 'le bouton reste disponible');
    }

    public function testLogoAndPhoneLayoutAreOnEveryPage(): void
    {
        $html = $this->render('auth/login', ['error' => null, 'old' => ['email' => '']]);

        $this->assertStringContainsString('<svg width="28" height="28"', $html, 'logo de la charte');
        $this->assertStringContainsString('<meta name="viewport" content="width=device-width', $html);
        $this->assertStringContainsString('@media (max-width: 640px)', $html, 'mise en page pour téléphone');
    }

    public function testForbiddenPageCanExplainWhy(): void
    {
        $html = $this->render('errors/403', ['message' => 'Le panier et les commandes sont réservés aux clients.']);

        $this->assertStringContainsString('Le panier et les commandes sont réservés aux clients.', $html);
    }

    private function gestionnaire(): User
    {
        $gestionnaire = new User($this->db);
        if (!$gestionnaire->findByEmail('gestionnaire@example.com')) {
            $gestionnaire->register('gestionnaire@example.com', 'secret-123');
            $gestionnaire->changerRole('gestionnaire');
        }

        return $gestionnaire;
    }

    private function client(): User
    {
        $client = new User($this->db);
        if (!$client->findByEmail('client@example.com')) {
            $client->register('client@example.com', 'secret-123');
        }

        return $client;
    }

    private function admin(): User
    {
        $admin = new User($this->db);
        $admin->findByEmail('admin@gmail.com');

        return $admin;
    }
}
