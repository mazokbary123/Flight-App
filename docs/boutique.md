# Boutique : guide pour s'y retrouver

Compte administrateur de test : **admin@gmail.com / admin1234**. Tout nouveau compte inscrit est **client**.

## 1. Le trajet d'une page

Exemple : on ouvre `/produits`.

1. **[routes.php](../app/config/routes.php)** : l'adresse `/produits` mène à `ProduitController`, fonction `catalogue`.
2. **Middleware** : avant la fonction, `AuthMiddleware` vérifie qu'on est connecté (sinon → `/login`).
3. **Contrôleur** [ProduitController.php](../app/Controller/Boutique/ProduitController.php) : lit les filtres de l'adresse, demande les produits au modèle.
4. **Modèle** [Produit.php](../app/Model/Boutique/Produit.php) : fait la requête SQL (`lister`, `compter`).
5. **Vue** [boutique/catalogue.php](../app/views/boutique/catalogue.php) : affiche le HTML.

## 2. Où trouver quoi

| Je cherche… | Fichier |
|-------------|---------|
| Toutes les adresses du site | [app/config/routes.php](../app/config/routes.php) |
| Produits : liste, fiche, créer, modifier, supprimer | contrôleur [ProduitController.php](../app/Controller/Boutique/ProduitController.php), modèle [Produit.php](../app/Model/Boutique/Produit.php) |
| Panier | [PanierController.php](../app/Controller/Boutique/PanierController.php), [PanierLigne.php](../app/Model/Boutique/PanierLigne.php) |
| Commandes (client et admin) | [CommandeController.php](../app/Controller/Boutique/CommandeController.php), [Commande.php](../app/Model/Boutique/Commande.php) |
| API JSON (besoin 2 : routes d'API protégées) | bloc `API JSON` de `ProduitController` (`apiListe`, `apiFiche`) et de `CommandeController` (`apiMesCommandes`, `apiDetail`, `apiToutes`) ; adresses dans le groupe `/api` de `routes.php` |
| Rôles / page Autorisations | voir § 3 |
| Alertes du tableau de bord | [TableauBordController.php](../app/Controller/Boutique/TableauBordController.php) (requêtes SQL), filtres `retard` et `dispo=bas` dans les modèles |
| Langues | [Traducteur.php](../app/Utils/Traducteur.php), textes dans [app/lang/](../app/lang/) |
| Perte de connexion | [formulaires.js](../public/js/formulaires.js) (navigateur) et [AntiDoublonMiddleware.php](../app/Middleware/AntiDoublonMiddleware.php) (serveur) |
| Vérification des formulaires | [BoutiqueValidator.php](../app/Utils/BoutiqueValidator.php) |
| Pages HTML client / admin | [app/views/boutique/](../app/views/boutique/), [app/views/admin/](../app/views/admin/) |
| Tables et données de test | [migrations/20261206100000_create_boutique.sql](../migrations/20261206100000_create_boutique.sql) (et [schema.sql](../schema.sql), [seed.sql](../seed.sql), schéma dessiné : [modele-donnees.md](modele-donnees.md)) |

Dans chaque modèle, les fonctions sont rangées par blocs : `LISTE` (`lister`, `compter`), `CRUD` (`trouver`, `creer`, `modifier`, `supprimer`), `ACTIONS`, `OUTILS`.
Dans chaque contrôleur : `CLIENT`, `ADMIN`, `API JSON`, `OUTILS`.

## 3. Le rôle (client / gestionnaire / admin), étape par étape

| Étape | Où |
|-------|-----|
| 1. La colonne `role` de la table `user` (`client` par défaut) | migration `…_create_boutique.sql` |
| 2. À l'inscription, le rôle est toujours `client` | `User::register()` |
| 3. Savoir le rôle de quelqu'un | `User::isAdmin()`, `isGestionnaire()`, `isClient()` |
| 4. Bloquer les pages admin (403) : relit le rôle en base à chaque requête | [AdminMiddleware.php](../app/Middleware/AdminMiddleware.php) |
| 5. Brancher ce contrôle sur toutes les adresses `/admin/...` | groupe `/admin` dans `routes.php` |
| 6. Afficher les liens admin seulement aux admins | [layout/header.php](../app/views/layout/header.php) |
| 6 bis. Panier et achat réservés aux clients (403 pour l'admin et le gestionnaire) | [ClientMiddleware.php](../app/Middleware/ClientMiddleware.php) |
| 7. Changer le rôle d'un compte | page `/admin/utilisateurs` : [UtilisateurController.php](../app/Controller/Auth/UtilisateurController.php) + `User::changerRole()` |

Cacher un lien (étape 6) ne protège rien : c'est l'étape 4 qui empêche un client d'ouvrir `/admin/...` en tapant l'adresse.

Les droits de chaque rôle :

| Action | Client | Gestionnaire | Admin |
|---|---|---|---|
| Voir les produits | Oui | Oui | Oui |
| Panier et commander | Oui | Non | Non |
| Voir les commandes | Les siennes | Toutes (lecture seule) | Toutes |
| Modifier son profil | Oui | Oui | Oui |
| Produits, statut des commandes, rôles, tableau de bord | Non | Non | Oui |

## 4. Pourquoi les statuts de commande sont écrits dans le code

`Commande::STATUTS` liste les 4 étapes : en attente, expédiée, livrée, annulée.
Le programme **agit selon l'étape** : seule une commande « en attente » peut être annulée, une annulation remet le stock, « expédiée » ne peut que devenir « livrée »… (`statutsSuivants()`).
Ces règles ont besoin de connaître les codes. Même rangés dans une table, il faudrait les écrire dans le code pour ces règles.
La base refuse aussi tout autre code (contrainte `CHECK` dans la migration). Même chose pour les rôles (`User::ROLES`).

## 5. `tableName()` dans chaque modèle

Chaque modèle dit quelle table SQL il utilise :

```php
protected static function tableName(): string
{
    return 'produit';
}
```

C'est utilisé dans le constructeur de [BaseModel.php](../app/Model/BaseModel.php) : `new Produit($db)` travaille alors sur la table `produit` (`find`, `insert`, `update`, `delete`…).

## 6. Les besoins et les pièges évités

| Besoin | Piège | Solution |
|--------|-------|----------|
| 2 Autorisation | Vérifier seulement dans l'interface | `AdminMiddleware` côté serveur (§ 3) |
| | Rôle envoyé par le client | Rôle relu en base, jamais lu dans un formulaire |
| | Route d'API oubliée | `/api/...` dans le même groupe protégé (JSON 401 / 403) |
| | Voir les données d'un autre par l'id | `Commande::trouverPour()` : un client ne voit que ses commandes (sinon 404) |
| | Trop de rôles | 3 rôles simples ; un admin ne peut pas changer son propre rôle |
| 3 Navigation | Même menu pour tous | Menu selon le rôle |
| | Pas de retour | Fil d'Ariane + lien « Retour » |
| | Liens morts | Page 404 pour toute adresse inconnue |
| | État perdu au rafraîchissement | Recherche, filtres, tri et page dans l'adresse |
| 4 Liste | Tout charger | `LIMIT` / `OFFSET` : seulement la page affichée |
| | Recherche à chaque lettre | Formulaire envoyé par le bouton « Rechercher » |
| | Tri limité à la page | `ORDER BY` SQL sur toute la table ; colonnes autorisées seulement |
| | Liste vide sans message | « Aucun produit ne correspond… » |
| | Filtres perdus au retour | Les filtres suivent vers la fiche et reviennent avec « Retour » |
| 5 Détail | Id inexistant | Page 404 |
| | Requêtes N+1 | Jointures (`join`) |
| | Données sensibles | Jamais le mot de passe dans une liste ; API : champs choisis |
| | Actions visibles sans droit | Boutons selon le droit + contrôle serveur |
| | Lien non partageable | Une adresse par élément : `/produits/12` |
| 6 Formulaire | Validation seulement dans le navigateur | `BoutiqueValidator` côté serveur |
| | Messages vagues | Un message précis sous chaque champ |
| | Double envoi | Bouton désactivé (`data-once`), redirection après envoi, transaction |
| | Saisie perdue | Formulaire ré-affiché avec la saisie |
| | Trop de champs | Commande : 1 champ ; produit : 5 champs, stock 0 par défaut |
| 9 Profil et paramètres | Mot de passe changé sans vérifier l'ancien | Ancien mot de passe obligatoire (`AccountController::modifierMotDePasse`) |
| | Rôle modifiable depuis le profil | Le rôle n'est pas dans le formulaire ; seul un admin le change (page Autorisations) |
| | Préférences perdues à la déconnexion | Langue et notifications gardées en base (table `preference_utilisateur`) |
| | E-mail modifié sans vérification | Mot de passe actuel redemandé, adresse unique |
| | Paramètres éparpillés | Tout sur une seule page : « Mon compte » (`/account`) |
| 10 Retour utilisateur | Aucun message après une action | Message flash (`App\Utils\Flash`) affiché une seule fois sur la page suivante |
| | Message technique affiché | Page `errors/500` simple ; le détail va dans `app/log/` |
| | Chargement sans fin | Bouton « Envoi… » puis remis en état au retour arrière (`pageshow`) |
| | Couleur seule | Préfixe « Succès : » / « Erreur : » et icône ✓ / ⚠ |
| | Liste vide sans explication | Message « Aucun… » (catalogue, commandes, tableau de bord) |
