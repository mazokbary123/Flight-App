# Flight-App

Application web en PHP construite avec [Flight PHP](https://docs.flightphp.com) (projet ITU S5).
Ce document explique comment lancer le projet sur votre machine et comment il est organisé.

Fonctionnalités en place :

- **Compte** : inscription, connexion par **JWT**, mot de passe oublié, vérification de l'adresse e-mail, profil.
- **Boutique** : catalogue, panier, commandes, corbeille, tableau de bord, 3 rôles (client, gestionnaire, admin).
- **Sécurité** : journal des actions sensibles (`/admin/journal`), historique des statuts de commande.
- **Confort** : alertes du tableau de bord (stock bas, commandes en retard), site en français, malgache ou anglais, message et bouton « Réessayer » quand la connexion est coupée.

Les **e-mails sont simulés** : le site les écrit dans le fichier `app/log/emails.log`. Ouvrez ce fichier pour trouver le lien de vérification ou de mot de passe oublié.

---

## 1. Prérequis

| Outil | Version | Vérifier avec |
|-------|---------|---------------|
| PHP | 8.2 ou plus | `php -v` |
| Extension `pdo_sqlite` | activée | `php -m` (doit lister `pdo_sqlite`) |
| Composer | 2.x | `composer -V` |
| Git | — | `git --version` |

> **Windows / XAMPP** : si `pdo_sqlite` n'apparaît pas dans `php -m`, ouvrez le `php.ini` indiqué par `php --ini` et retirez le `;` devant `extension=pdo_sqlite` et `extension=sqlite3`.

---

## 2. Installation (une seule fois)

Les commandes ci-dessous fonctionnent dans PowerShell, Git Bash, macOS et Linux.

```bash
# 1. Récupérer le code
git clone <url-du-depot> Flight-App
cd Flight-App

# 2. Installer les dépendances PHP (crée le dossier vendor/)
composer install

# 3. Créer les deux fichiers de configuration locaux (non versionnés)
cp app/config/config_sample.php app/config/config.php
cp .env.example .env
```

Ouvrez ensuite **`.env`** et vérifiez ces lignes :

```dotenv
JWT_SECRET=                         # clé qui signe les connexions : à remplir (voir ci-dessous)
DB_DRIVER=sqlite
DB_SQLITE_PATH=ecommerce.sqlite     # fichier de la base de données
```

**`JWT_SECRET` est obligatoire** (au moins 32 caractères). Générez-en un et collez-le après `JWT_SECRET=` :

```bash
php -r "echo bin2hex(random_bytes(32));"
```

Chaque personne a sa propre clé ; ne la partagez pas et ne la mettez jamais sur git.

> `.env` est le fichier lu par l'application. `.env.example` n'est qu'un modèle : ne mettez jamais de mot de passe dedans.

```bash
# 4. Créer la base et ses tables
php runway migrate
```

Cette commande crée le fichier `ecommerce.sqlite` s'il n'existe pas et applique tous les fichiers de `migrations/`. Elle peut être relancée sans risque : elle n'applique que les migrations nouvelles.

---

## 3. Lancer le projet

```bash
composer start  
"ou" php -S localhost:8000 -t public
```

Puis ouvrez **http://localhost:8000**.

| Page | Adresse |
|------|---------|
| Accueil (renvoie vers la connexion, ou vers « Mon compte » si déjà connecté) | http://localhost:8000/ |
| Inscription | http://localhost:8000/register |
| Connexion | http://localhost:8000/login |
| Mot de passe oublié (le lien arrive dans `app/log/emails.log`) | http://localhost:8000/forgot-password |
| Mon compte (connecté uniquement) | http://localhost:8000/account |
| Journal des actions (admin) | http://localhost:8000/admin/journal |

### Arrêter le serveur

`Ctrl + C` dans le terminal où tourne `composer start`.

---

## 4. Comment marche le projet

### Le trajet d'une requête

```
Navigateur ──► public/index.php                  point d'entrée unique
                 └─► app/config/bootstrap.php     lit .env + config.php
                       └─► app/config/services.php crée la base, les vues, la session, l'injection de dépendances
                       └─► app/config/routes.php   associe chaque URL à un contrôleur
                             │
                             ▼
                       Middlewares                 vérifications avant le contrôleur
                         • SecurityHeaders         en-têtes de sécurité
                         • Csrf                    jeton anti-falsification sur chaque formulaire
                         • Auth / Guest            page réservée aux connectés / aux visiteurs
                             │
                             ▼
                       Contrôleur                  lit le formulaire, appelle les modèles
                             │
                             ▼
                       Modèle (ActiveRecord)       lit / écrit dans la base SQLite
                             │
                             ▼
                       Vue (HTML + PHP)            produit la page HTML renvoyée au navigateur
```

### Organisation des dossiers

Le code est rangé **par module** : tout ce qui concerne l'authentification est dans un dossier `Auth/`, à chaque niveau.

```
Flight-App/
├── .env                      configuration locale (non versionnée)
├── schema.sql                structure de la base (tables, index), sans données
├── seed.sql                  données de test (comptes, catégories, produits, commandes)
├── base.sql                  ancien fichier unique, plus à jour : utilisez schema.sql et seed.sql
├── migrations/               fichiers SQL appliqués par « php runway migrate »
├── public/index.php          point d'entrée du site
├── public/js/formulaires.js  envoi des formulaires, perte de connexion, recherche
├── app/
│   ├── config/               bootstrap, services, routes
│   ├── Controller/
│   │   ├── BaseController.php        méthodes communes à tous les contrôleurs
│   │   └── Auth/                     Register, Login, PasswordReset, Account
│   ├── Model/
│   │   ├── BaseModel.php             connexion à la base commune à tous les modèles
│   │   └── Auth/                     User, LoginAttempt
│   ├── Middleware/           Auth, Guest, Csrf, SecurityHeaders
│   ├── Utils/                services : Auth, Jwt, AuthCookie, AuthValidator, Csrf, Token
│   ├── lang/                 traductions : en.php (anglais), mg.php (malgache)
│   ├── views/
│   │   ├── layout/                   header.php + footer.php : haut et bas de chaque page (menu, messages)
│   │   ├── auth/                     formulaires d'authentification (_field.php = un champ)
│   │   └── account/                  page « Mon compte »
│   └── log/                  journaux d'erreurs (Tracy)
└── tests/Unit/Auth/          tests automatiques du module
```

### La base de données (module Auth)

| Table | Rôle |
|-------|------|
| `user` | comptes : e-mail, mot de passe **haché** |
| `tentative_connexion` | historique des connexions, pour bloquer les attaques par essais répétés |

Il n'y a **pas de table de session** : l'utilisateur connecté est porté par un **JWT** signé, rangé dans le cookie `auth_token` et valable 8 h.

### La boutique (besoins 2 à 6)

| Table | Rôle |
|-------|------|
| `user.role` | `client` (par défaut), `gestionnaire` ou `admin` |
| `categorie`, `produit` | catalogue (prix en Ariary, nombres entiers) |
| `panier_ligne` | panier de chaque utilisateur |
| `commande`, `commande_ligne`, `commande_historique` | commandes, produits commandés, changements de statut |

`php runway migrate` crée ces tables avec des données de test : 4 catégories, 30 produits et le compte administrateur **admin@gmail.com / admin1234**. Pour recréer une base à partir de zéro, sans les migrations :

```bash
sqlite3 ecommerce.sqlite < schema.sql
sqlite3 ecommerce.sqlite < seed.sql
```

`seed.sql` ajoute aussi 4 commandes de test (pour le tableau de bord, dont une en retard) et deux comptes : **gestionnaire@gmail.com / gestion1234** et **client@gmail.com / client1234**. Le schéma dessiné des tables est dans [docs/modele-donnees.md](docs/modele-donnees.md).

**Guide pour débutant** (où trouver quoi, le rôle étape par étape, les pièges évités) : [docs/boutique.md](docs/boutique.md).

### Langues, alertes et perte de connexion

- **Langue** : chacun la choisit dans « Mon compte », partie Préférences (table `preference_utilisateur`). Le français est écrit dans les vues : `<?= $e($t('Panier')) ?>`. Pour traduire un nouveau texte, on l'ajoute dans `app/lang/en.php` et `app/lang/mg.php` ; sans traduction, il reste en français.
- **Notifications** : quand l'admin change le statut d'une commande, le client reçoit un e-mail (simulé), sauf s'il a décoché la case.
- **Alertes** : stock bas = de 1 à 5 exemplaires (`Produit::SEUIL_STOCK_BAS`) ; commande en retard = « en attente » depuis plus de 2 jours (`Commande::DELAI_RETARD_JOURS`).
- **Corbeille** : un produit restauré garde ses anciennes commandes, mais ne revient pas dans les paniers. La corbeille ne se vide jamais toute seule.
- **Perte de connexion** : le formulaire reste rempli et un bouton « Réessayer » apparaît. Chaque envoi a une clé unique (table `envoi_formulaire`) : si le premier envoi était arrivé, le deuxième n'est pas enregistré.

### Règles de sécurité appliquées

- Les mots de passe sont hachés (`password_hash`), jamais stockés en clair.
- La connexion est un JWT signé avec `JWT_SECRET` (HS256) : impossible de le modifier sans la clé ; il expire au bout de 8 h.
- Le cookie `auth_token` est `HttpOnly` (illisible par JavaScript) et `SameSite=Lax`.
- Le message d'erreur de connexion est le même que l'e-mail existe ou non.
- Après **5 échecs** sur un e-mail (ou 20 depuis une même adresse IP) en 15 minutes, la connexion est bloquée temporairement.
- Chaque formulaire contient un jeton CSRF.
- Aucun secret n'est écrit dans le code : tout passe par `.env`.
- « Mot de passe oublié » envoie un lien valable **30 minutes** et **une seule fois** ; le message est le même que le compte existe ou non ; 3 demandes par heure au maximum pour une adresse.
- Il faut une adresse e-mail **vérifiée** pour passer une commande.
- Les connexions échouées, suppressions, changements de rôle, de mot de passe et d'adresse sont notés dans un journal.

Détails : [SECURITY.md](SECURITY.md).

---

## 5. Ajouter un nouveau besoin

Exemple pour un module « Produit ». Suivez la même organisation que `Auth` :

1. **Base de données** : créez `migrations/AAAAMMJJHHMMSS_create_produit.sql`, puis lancez `php runway migrate`.
2. **Modèle** : `app/Model/Produit/Produit.php`, namespace `App\Model\Produit`, qui étend `App\Model\BaseModel`.
3. **Contrôleur** : `app/Controller/Produit/ProduitController.php`, namespace `App\Controller\Produit`, qui étend `App\Controller\BaseController`. Un contrôleur par fonctionnalité.
4. **Vues** : `app/views/produit/*.php` : du HTML, avec `require` de `layout/header.php` en haut et `layout/footer.php` en bas. Chaque valeur affichée passe par `<?= $e($valeur) ?>` (protection XSS).
5. **Routes** : ajoutez-les dans `app/config/routes.php`.
6. **Tests** : `tests/Unit/Produit/`, puis `composer check`.

Règles détaillées pour chaque dossier : [AGENTS.md](AGENTS.md) et les fichiers `AGENTS.md` de chaque sous-dossier.

### Modifier la base de données : les migrations

Le fichier de base (`ecommerce.sqlite`) **n'est pas partagé** par git : chacun a le sien. Ce qui est partagé, ce sont les fichiers de `migrations/`, qui décrivent comment construire la base.

- **Toute nouvelle table ou colonne** = un **nouveau** fichier dans `migrations/`, nommé `AAAAMMJJHHMMSS_description.sql` (date et heure de création, pour l'ordre).
- **Ne jamais modifier** une migration déjà poussée sur git : les autres l'ont déjà appliquée, la modification ne serait jamais rejouée chez eux. Pour changer une table existante, créez une nouvelle migration (`ALTER TABLE …`).
- Après un `git pull`, chacun lance `php runway migrate` : seules les migrations nouvelles sont appliquées (la table `_migrations` garde la liste de celles déjà faites).

---

## 6. Commandes utiles

| Commande | Rôle |
|----------|------|
| `composer start` | lance le serveur sur http://localhost:8000 |
| `php runway migrate` | crée / met à jour les tables |
| `composer test` | lance les tests automatiques (PHPUnit) |
| `composer analyse` | vérifie le code (PHPStan niveau 8) |
| `composer check` | les deux à la suite, à lancer avant chaque commit |

---

## 7. Fonctions non terminées et limites

| Fonction | État |
|---|---|
| E-mails | Simulés dans `app/log/emails.log` : aucun vrai envoi |
| Traduction | Menu, pages du client, titres et boutons principaux. Restent en français : les messages d'erreur, les e-mails, et le détail des pages de l'administrateur |
| Traduction malgache | À relire |
| Hors ligne | On peut renvoyer un formulaire, mais on ne peut pas ouvrir de page sans réseau |
| Catégories | Pas de page pour les créer ou les modifier |
| Heures affichées | En UTC (3 heures de moins qu'à Madagascar) |
| Clés étrangères | Écrites dans le schéma, mais pas activées dans SQLite : c'est le code PHP qui protège les données liées |
| Maquettes, test par une personne extérieure | Pas encore faits |

---

## 8. Problèmes fréquents

| Symptôme | Solution |
|----------|----------|
| `could not find driver` | L'extension `pdo_sqlite` n'est pas activée (voir [Prérequis](#1-prérequis)). |
| Erreur au démarrage sur `config.php` | Vous avez oublié `cp app/config/config_sample.php app/config/config.php`. |
| `no such table` ou `no such column` (ex. `adresse_ip`) | La base est ancienne. Supprimez `ecommerce.sqlite` puis relancez `php runway migrate`. **Attention : cela efface les données.** |
| Page « 403 » en envoyant un formulaire | Le jeton CSRF a expiré (page restée ouverte longtemps ou session terminée). Rechargez la page et recommencez. |
| « Trop de tentatives » à la connexion | Protection contre les essais répétés : attendez 15 minutes. |
| `JWT_SECRET manquant ou trop court` | Remplissez `JWT_SECRET` dans `.env` (voir [Installation](#2-installation-une-seule-fois)). |
| Déconnecté après avoir changé `JWT_SECRET` | Normal : les anciens JWT ne sont plus valides. Reconnectez-vous. |
| `composer : commande introuvable` | Installez Composer : https://getcomposer.org/download/ |

---

## Pour aller plus loin

- **Fonctionnement détaillé de l'authentification**, avec de vraies données : [docs/authentification.md](docs/authentification.md)
- **Schéma des tables** : [docs/modele-donnees.md](docs/modele-donnees.md)
- **API JSON des commandes (v1 et v2)**, avec la connexion par curl : [docs/API.md](docs/API.md)
- **Charte graphique** : [docs/charte.md](docs/charte.md)
- **Note de recherche** (pistes et sources) : [docs/note-recherche.md](docs/note-recherche.md)
- Documentation du skeleton Flight utilisé comme base (en anglais) : [docs/flight-skeleton.md](docs/flight-skeleton.md)
- Documentation officielle de Flight : https://docs.flightphp.com

## Licence

MIT, voir [LICENSE](LICENSE).
