# Authentification : comment ça marche

Ce document explique le **Besoin 1 : Authentification**, avec de vraies données relevées en faisant tourner l'application.
Pour installer et lancer le projet, voir le [README](../README.md).

> Les e-mails sont **simulés** : ils sont écrits dans `app/log/emails.log`.

---

## 1. L'idée en 4 phrases

1. Le **mot de passe** sert **une seule fois** : au moment de la connexion. Il n'est jamais stocké en clair, seulement son hash (`password_hash`).
2. Si le mot de passe est bon, le serveur fabrique un **JWT** : un petit texte qui dit « je suis l'utilisateur n°1, valable jusqu'à 02:30 », **signé** avec une clé secrète (`JWT_SECRET` dans `.env`).
3. Le JWT est rangé dans un **cookie** du navigateur (`auth_token`). Rien n'est écrit en base à la connexion.
4. À chaque page, le serveur vérifie la **signature** et la **date d'expiration** du JWT. Si l'une des deux est fausse, l'utilisateur est renvoyé vers la connexion.

---

## 2. Les fichiers

| Dossier | Fichier | Rôle |
|---------|---------|------|
| `app/Model/Auth/` | `User.php` | un compte : e-mail + hash du mot de passe |
| | `LoginAttempt.php` | historique des tentatives, pour bloquer les attaques |
| | `JetonCompte.php` | jetons des liens envoyés par e-mail (hachés, avec une date d'expiration) |
| | `DemandeLien.php` | limite le nombre de demandes de lien |
| `app/Utils/` | `Jwt.php` | **fabriquer et vérifier un JWT** (signature HS256) |
| | `AuthCookie.php` | lire / écrire / effacer le cookie `auth_token` |
| | `Auth.php` | connecter, déconnecter, savoir qui est connecté |
| | `AuthValidator.php` | vérifier l'e-mail et le mot de passe saisis |
| | `Csrf.php` | jeton caché des formulaires |
| | `LiensCompte.php` | crée un lien et l'envoie par e-mail |
| | `EmailSimule.php` | écrit l'e-mail dans `app/log/emails.log` |
| | `Token.php` | jeton aléatoire (CSRF) et heure UTC |
| `app/Controller/Auth/` | `RegisterController.php` | inscription |
| | `LoginController.php` | connexion, déconnexion |
| | `PasswordResetController.php` | mot de passe oublié |
| | `VerificationEmailController.php` | vérification de l'adresse e-mail |
| | `AccountController.php` | page « Mon compte » |
| `app/Middleware/` | `CsrfMiddleware.php` | refuse un formulaire sans jeton CSRF valide (403) |
| | `AuthMiddleware.php` | page réservée aux connectés, sinon renvoi vers `/login` |
| | `GuestMiddleware.php` | `/login`, `/register`, `/forgot-password`, `/reset-password` réservés aux non-connectés |
| | `EmailVerifieMiddleware.php` | passer une commande demande une adresse vérifiée |
| `app/views/auth/` | `*.php` | les formulaires (HTML + un peu de PHP) |

Ordre d'exécution pour chaque requête : **route → middlewares → contrôleur → modèles → vue**.

---

## 3. Le JWT, morceau par morceau

Un JWT, ce sont **trois parties** séparées par des points :

```
eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOjEsImVtYWlsIjoiYWxpY2VAZXhhbXBsZS5jb20iLCJpYXQiOjE3OTY0OTU0MjQsImV4cCI6MTc5NjUyNDIyNH0.Xr3f…
└──────────── en-tête ──────────────┘ └─────────────────────────────── contenu ───────────────────────────────────────────────────┘ └ signature ┘
```

| Partie | Décodée | Rôle |
|--------|---------|------|
| en-tête | `{"alg":"HS256","typ":"JWT"}` | comment c'est signé |
| contenu | `{"sub":1,"email":"alice@example.com","iat":1796495424,"exp":1796524224}` | **qui** (`sub` = id de l'utilisateur) et **jusqu'à quand** |
| signature | `HMAC-SHA256(en-tête.contenu, JWT_SECRET)` | preuve que c'est le serveur qui l'a fabriqué |

- `iat` (*issued at*) = émis le 2026-12-05 18:30:24 UTC ; `exp` (*expires*) = expire le 2026-12-06 02:30:24 UTC, soit **8 h** plus tard.
- Le contenu est seulement **encodé** (base64), **pas chiffré** : n'importe qui peut le lire. On n'y met donc jamais de mot de passe.
- Le contenu ne peut pas être **modifié** : si quelqu'un remplace `"sub":1` par `"sub":2`, la signature ne correspond plus et le serveur refuse. Pour refaire une bonne signature, il faudrait connaître `JWT_SECRET`.

C'est pourquoi **`JWT_SECRET` doit rester secret** : il est dans `.env` (jamais sur git), et chaque personne génère le sien.

### Où sont les données

```
┌─────────────────────────────┐
│ NAVIGATEUR                  │   cookie auth_token = eyJhbGciOi….eyJzdWIiOjEs….Xr3f…   (HttpOnly)
│                             │   cookie PHPSESSID  = 374687af…   (jeton CSRF des formulaires)
└──────────────┬──────────────┘
               │ renvoyés automatiquement à chaque clic
               ▼
┌─────────────────────────────┐
│ SERVEUR : Jwt::decode()     │   signature OK ? exp > maintenant ?  →  sub = 1
└──────────────┬──────────────┘
               │ User::findById(1)
               ▼
┌─────────────────────────────┐
│ BASE : table `user`         │   id = 1 → alice@example.com
└─────────────────────────────┘
```

La session PHP (`PHPSESSID`) existe encore, mais **ne sert plus à savoir qui est connecté** : elle garde seulement le jeton CSRF des formulaires.

---

## 4. Les parcours, avec de vraies données

Les heures sont en UTC.

### 4.1 Inscription : `POST /register`

Envoyé : `email=Alice@Example.com`, `password=secret-123`, `password_confirmation=secret-123`, `_csrf=544da7e1…`

| # | Code | Ce qui se passe |
|---|------|-----------------|
| 1 | `CsrfMiddleware` | le jeton `_csrf` correspond à celui de la session ✔ |
| 2 | `GuestMiddleware` | Alice n'est pas déjà connectée ✔ |
| 3 | `AuthValidator::email()` / `newPassword()` | e-mail valide, 8 caractères minimum, confirmation identique ✔ |
| 4 | `User::emailExists()` | aucun compte avec cet e-mail ✔ |
| 5 | `User::register()` | e-mail mis en minuscules, mot de passe haché, `INSERT` |
| 6 | `Auth::login()` | JWT créé et déposé dans le cookie : Alice est connectée directement |
| 7 | `redirect('/account')` | page « Mon compte » |

Résultat en base (une seule ligne, aucune table de session) :

```
user   id=1 | email=alice@example.com | mot_de_passe_hash=$2y$10$5ErLsDyj…
```

### 4.2 Connexion : `POST /login`

Code : `LoginController::store()` → `Auth::attempt()`

```
1. LoginAttempt::isBlocked()   trop d'échecs récents ?          oui → 429 « Trop de tentatives »
2. User::authenticate()        password_verify(saisi, hash) ?
3. LoginAttempt::record()      enregistre la tentative
4. échec  → 401 « Adresse e-mail ou mot de passe incorrect. »  (même message si l'e-mail n'existe pas)
5. succès → Auth::login()
```

Ce que fait `Auth::login()` :

```php
$token = $this->jwt->encode(['sub' => 1, 'email' => 'alice@example.com'], self::TTL);  // signe le JWT (8 h)
$this->cookie->set($token, $now + self::TTL);                                            // Set-Cookie: auth_token=…; HttpOnly; SameSite=Lax
$this->csrf->rotate();                                                                   // nouveau jeton CSRF
```

Réponse HTTP envoyée au navigateur :

```
HTTP/1.1 303 See Other
Location: /account
Set-Cookie: auth_token=eyJhbGciOi…; expires=Sun, 06 Dec 2026 02:30:24 GMT; path=/; httponly; samesite=Lax
```

### 4.3 Chaque page : qui est connecté ?

Code : `AuthMiddleware` → `Auth::check()` → `Auth::user()`

```
cookie auth_token = eyJhbGciOi….eyJzdWIiOjEs….Xr3f…
  → Jwt::decode()
      1. recalcule HMAC-SHA256(en-tête.contenu, JWT_SECRET) et compare à la signature   différent → refusé
      2. l'en-tête dit bien "alg":"HS256"                                                 sinon     → refusé
      3. exp (02:30:24) > maintenant ?                                                    non       → refusé
  → sub = 1 → User::findById(1) → Alice
refusé → cookie effacé → redirection vers /login
```

Ce test est refait **à chaque page**, sans lire de table de session.

### 4.4 Déconnexion : `POST /logout`

Code : `LoginController::logout()` → `Auth::logout()`

```
Set-Cookie: auth_token=deleted; expires=Thu, 01 Jan 1970 …    (le navigateur supprime le cookie)
```

Limite à connaître : un JWT n'est enregistré nulle part côté serveur, donc on ne peut pas « l'annuler ». Si quelqu'un avait **copié** le JWT avant la déconnexion, ce JWT resterait valable jusqu'à son `exp`. Le cookie `HttpOnly` (illisible par JavaScript) limite ce risque.

### 4.5 Mot de passe oublié

Code : `PasswordResetController`

```
1. POST /forgot-password           e-mail seulement
     trop de demandes ?            oui → 429 « Trop de demandes. Réessayez dans une heure. »
     le compte existe ?            oui → un lien est envoyé (non → rien)
     message affiché               le même dans les deux cas
2. GET /reset-password?jeton=...   le jeton est bon ?   non → 410 « Ce lien a expiré ou a déjà été utilisé. »
3. POST /reset-password            nouveau mot de passe ; le jeton est marqué « utilisé »
```

- Le jeton fait 32 octets aléatoires. La base ne garde que son hash **SHA-256** (`jeton_compte.jeton_hash`) : voler la base ne donne pas les liens.
- Un nouveau lien annule l'ancien.

### 4.6 Vérification de l'adresse e-mail

Code : `VerificationEmailController`, `EmailVerifieMiddleware`

- À l'inscription, un lien est envoyé. Tant qu'il n'est pas ouvert, `user.email_verifie_le` vaut `NULL` : on peut remplir son panier, mais pas commander.
- Changement d'adresse : la nouvelle attend dans `user.email_en_attente`. L'ancienne reste utilisée jusqu'à l'ouverture du lien.
- Les comptes créés avant cette fonction sont considérés comme vérifiés.

---

## 5. Les durées

Toutes les durées sont en **secondes**, écrites sous forme de calcul pour rester lisibles.

| Quoi | Valeur | Où |
|------|--------|----|
| Connexion (JWT + cookie) | `8 * 60 * 60` = 8 h | `Auth::TTL` |
| Fenêtre de blocage | 900 s = 15 min | `LoginAttempt::WINDOW_SECONDS` |
| Lien « mot de passe oublié » | `30 * 60` = 30 min | `JetonCompte::DUREES` |
| Lien de vérification de l'e-mail | `24 * 60 * 60` = 24 h | `JetonCompte::DUREES` |
| Limite de demandes de lien | 3 par adresse (10 par IP) en 1 h | `DemandeLien` |

**Comment ça expire :**

1. À la connexion : `exp = maintenant + 8 h` est écrit **dans le JWT** (et le cookie a la même date d'expiration).
2. À chaque page : `Jwt::decode()` refuse le JWT si `exp <= maintenant`.

La durée est comptée **depuis la connexion**, même si l'utilisateur est actif. Après 8 h, il faut se reconnecter.

---

## 6. Les pièges du PDF et leur solution

| Piège | Solution dans le code |
|-------|-----------------------|
| Mot de passe en clair | `password_hash()` / `password_verify()` dans `User` |
| Jeton sans date d'expiration | `exp` dans chaque JWT, vérifié par `Jwt::decode()` |
| Erreur trop précise (« e-mail inconnu ») à la connexion | message unique `LoginController::INVALID_CREDENTIALS` ; un hash factice pour que la vérification prenne le même temps |
| Aucune limite de tentatives | `LoginAttempt` : 5 échecs par e-mail ou 20 par IP en 15 min → 429 |
| Secret JWT écrit dans le code | `JWT_SECRET` dans `.env` (non versionné) ; le site refuse de démarrer s'il fait moins de 32 caractères |

Protections en plus :

- **Signature vérifiée à temps constant** (`hash_equals`) et **`"alg":"none"` refusé**.
- **Cookie `auth_token`** : inaccessible au JavaScript (`HttpOnly`), non envoyé par les autres sites (`SameSite=Lax`), `Secure` en HTTPS.
- **CSRF** : un jeton caché dans chaque formulaire, contrôlé par `CsrfMiddleware`, renouvelé à la connexion et à la déconnexion.

---

## 7. Voir les données soi-même

| Quoi | Comment |
|------|---------|
| Le cookie `auth_token` | dans le navigateur : F12 → Application (Chrome) ou Stockage (Firefox) → Cookies |
| Le contenu du JWT | copier la 2ᵉ partie (entre les deux points) dans un décodeur base64, ou coller le JWT entier sur https://jwt.io (uniquement avec des données de test) |
| Les tables | ouvrir `ecommerce.sqlite` avec [DB Browser for SQLite](https://sqlitebrowser.org/) |
| Les tests automatiques | `tests/Unit/Auth/` (dont `JwtTest.php`), lancés avec `composer test` |
