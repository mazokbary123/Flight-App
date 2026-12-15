# API des commandes

L'API donne en JSON les mêmes commandes que la page `/commandes`. Elle existe en deux versions :

| Version | Adresse | État |
|---|---|---|
| v1 | `/api/v1/commandes` | **Dépréciée**, retirée le 30 juin 2027 |
| v2 | `/api/v2/commandes` | Stable, à utiliser |

Les deux versions lisent et écrivent avec le **même modèle** (`App\Model\Boutique\Commande`) que les pages web. Seule la forme du JSON change.

`GET /api` donne cette liste en JSON, sans connexion :

```
$ curl -i http://localhost:8000/api
HTTP/1.1 200 OK

{"versions":[{"version":"v1","adresse":"/api/v1","etat":"dépréciée","retrait":"Wed, 30 Jun 2027 23:59:59 GMT"},{"version":"v2","adresse":"/api/v2","etat":"stable"}]}
```

Chaque réponse d'une adresse `/api/v1/...` ou `/api/v2/...` porte l'en-tête `X-API-Version: 1` ou `X-API-Version: 2`, même une erreur.

Les anciennes adresses sans version (`/api/commandes`, `/api/produits`, besoin 2 du projet) existent toujours et ne font pas partie de ce document.

---

## 1. Avant de commencer : se connecter

L'API a les mêmes droits que le site : **il faut être connecté**. Avec curl, on donne son adresse e-mail et son mot de passe avec l'option `-u`, à chaque appel :

```bash
curl -i -u client@gmail.com:client1234 http://localhost:8000/api/v2/commandes
```

Sans `-u` (ou avec un mauvais mot de passe), la réponse est `401`. Après 5 mauvais mots de passe en 15 minutes, elle est `429` : il faut attendre.

Comptes de test (`seed.sql`) : client `client@gmail.com` / `client1234`, admin `admin@gmail.com` / `admin1234`.

**PowerShell (Windows)** : tapez `curl.exe`, pas `curl`. Pour `POST` et `PUT`, mettez le JSON dans un fichier : PowerShell 5.1 enlève les guillemets d'un JSON écrit dans la commande, et le serveur répond `400 Corps JSON invalide`.

```powershell
'{"adresse":"Lot IVG 12, Analakely","lignes":[{"produit_id":1,"quantite":2}]}' | Out-File -Encoding ascii commande.json
curl.exe -i -X POST -u client@gmail.com:client1234 -H "Content-Type: application/json" --data-binary "@commande.json" http://localhost:8000/api/v2/commandes
```

Un navigateur déjà connecté au site peut aussi ouvrir les adresses `GET` de l'API directement.

---

## 2. Qui peut faire quoi

| Action | Client | Gestionnaire | Admin |
|---|---|---|---|
| Lire la liste et une commande | Ses commandes seulement (celle d'un autre : `404`) | Toutes | Toutes |
| Créer (`POST`) | Oui, si son adresse e-mail est vérifiée | Non (`403`) | Non (`403`) |
| Changer le statut (`PUT`) | Seulement vers `annulee`, pour sa commande en attente | Non (`403`) | Oui, en suivant les étapes |
| Annuler (`DELETE`) | Sa commande, si elle est en attente | Non (`403`) | Oui, si elle est en attente |

Étapes d'une commande : `en_attente` → `expediee` → `livree`, ou `en_attente` → `annulee`. Une commande n'est **jamais effacée** : `DELETE` l'annule (les produits reviennent en stock) et elle reste visible avec le statut `annulee`.

---

## 3. Version 2 (à utiliser)

| Verbe | Adresse | Description | Codes de retour |
|---|---|---|---|
| GET | `/api/v2/commandes` | Liste paginée. Paramètres facultatifs : `page` (défaut 1), `limite` (défaut 10, maximum 100), `statut` | 200, 400, 401 |
| GET | `/api/v2/commandes/{id}` | Une commande | 200, 401, 404 |
| POST | `/api/v2/commandes` | Créer une commande | 201 (+ en-tête `Location`), 400, 401, 403, 409 |
| PUT | `/api/v2/commandes/{id}` | Changer le statut | 200, 400, 401, 403, 404, 409 |
| DELETE | `/api/v2/commandes/{id}` | Annuler la commande | 204, 401, 403, 404, 409 |

Corps attendus :

- **POST** : `{"adresse": "Lot IVG 12, Analakely", "lignes": [{"produit_id": 1, "quantite": 2}]}`. Le prix et le total sont calculés par le serveur ; un `total` envoyé est ignoré.
- **PUT** : `{"statut": "expediee"}`.

### Exemples

```
$ curl -i -u client@gmail.com:client1234 "http://localhost:8000/api/v2/commandes?page=2&limite=2"
HTTP/1.1 200 OK
Content-Type: application/json

{"data":[{"id":3,"client":"client@gmail.com","montant":{"valeur":39000,"devise":"MGA"},"statut":"en_attente","adresse":"Lot II A 12, Antananarivo","date_commande":"2026-12-15 08:05:51"},{"id":4,"client":"client@gmail.com","montant":{"valeur":20000,"devise":"MGA"},"statut":"en_attente","adresse":"Lot II A 12, Antananarivo","date_commande":"2026-12-10 08:05:51"}],"meta":{"page":2,"limite":2,"total":4}}

$ curl -i -u client@gmail.com:client1234 "http://localhost:8000/api/v2/commandes?statut=en_attente"
HTTP/1.1 200 OK

{"data":[ ...les commandes en attente... ],"meta":{"page":1,"limite":10,"total":2}}

$ curl -i -u client@gmail.com:client1234 http://localhost:8000/api/v2/commandes/3
HTTP/1.1 200 OK

{"data":{"id":3,"client":"client@gmail.com","montant":{"valeur":39000,"devise":"MGA"},"statut":"en_attente","adresse":"Lot II A 12, Antananarivo","date_commande":"2026-12-15 08:05:51"}}

$ curl -i -X POST -u client@gmail.com:client1234 -H "Content-Type: application/json" \
    -d '{"adresse":"Lot IVG 12, Analakely","lignes":[{"produit_id":1,"quantite":2}]}' http://localhost:8000/api/v2/commandes
HTTP/1.1 201 Created
Location: /api/v2/commandes/5

{"data":{"id":5,"client":"client@gmail.com","montant":{"valeur":50000,"devise":"MGA"},"statut":"en_attente","adresse":"Lot IVG 12, Analakely","date_commande":"2026-12-15 08:10:02"}}

$ curl -i -X PUT -u admin@gmail.com:admin1234 -H "Content-Type: application/json" \
    -d '{"statut":"expediee"}' http://localhost:8000/api/v2/commandes/3
HTTP/1.1 200 OK

{"data":{"id":3,"client":"client@gmail.com","montant":{"valeur":39000,"devise":"MGA"},"statut":"expediee","adresse":"Lot II A 12, Antananarivo","date_commande":"2026-12-15 08:05:51"}}

$ curl -i -X DELETE -u client@gmail.com:client1234 http://localhost:8000/api/v2/commandes/5
HTTP/1.1 204 No Content
```

### Erreurs de la v2

Toujours la même forme : `{"erreur": {"code": "...", "message": "...", "champs": {...}}}`. `champs` n'apparaît que pour `VALIDATION`, avec **toutes** les erreurs d'un coup.

```
$ curl -i -X POST -u client@gmail.com:client1234 -H "Content-Type: application/json" \
    -d '{"adresse":"Tana","lignes":[{"produit_id":1,"quantite":0}]}' http://localhost:8000/api/v2/commandes
HTTP/1.1 400 Bad Request

{"erreur":{"code":"VALIDATION","message":"Données invalides","champs":{"adresse":"Indiquez une adresse de livraison complète (au moins 10 caractères).","lignes":"ligne 1 : quantite doit être au moins 1"}}}
```

| Code | Statut HTTP | Quand |
|---|---|---|
| `VALIDATION` | 400 | Donnée manquante ou mauvaise (adresse, lignes, statut, filtre `statut`) |
| `JSON_INVALIDE` | 400 | Le corps n'est pas du JSON |
| `NON_CONNECTE` | 401 | Pas de `-u`, ou mauvais mot de passe |
| `CSRF` | 403 | Seulement pour un navigateur connecté au site : jeton du formulaire absent ou faux |
| `INTERDIT` | 403 | Le rôle ne permet pas l'action |
| `EMAIL_NON_VERIFIE` | 403 | Le client doit d'abord vérifier son adresse e-mail |
| `TROP_DE_TENTATIVES` | 429 | 5 mauvais mots de passe en 15 minutes : attendre |
| `INTROUVABLE` | 404 | Commande inconnue (ou d'un autre client), ou adresse inconnue sous `/api` |
| `VERBE` | 405 | Verbe non accepté sur cette adresse (ex. `PATCH`) |
| `CONFLIT` | 409 | Action impossible dans l'état actuel : stock insuffisant, étape interdite, commande déjà annulée |
| `INTERNE` | 500 | Erreur du serveur |

Dans le JSON brut, les lettres accentuées sont écrites `é` (é) : c'est du JSON normal, tout programme les relit correctement.

---

## 4. Version 1 (dépréciée)

Mêmes adresses et mêmes règles que la v2, avec `/api/v1` à la place de `/api/v2`. Différences : pas de pagination ni de filtre, réponse sans enveloppe, champs tels que la base les donne, erreur en un seul message.

| Verbe | Adresse | Description | Codes de retour |
|---|---|---|---|
| GET | `/api/v1/commandes` | Toutes les commandes visibles, de la plus ancienne à la plus récente | 200, 401 |
| GET | `/api/v1/commandes/{id}` | Une commande | 200, 401, 404 |
| POST | `/api/v1/commandes` | Créer | 201 (+ `Location`), 400, 401, 403, 409 |
| PUT | `/api/v1/commandes/{id}` | Changer le statut | 200, 400, 401, 403, 404, 409 |
| DELETE | `/api/v1/commandes/{id}` | Annuler | 204, 401, 403, 404, 409 |

Chaque réponse de la v1 contient les en-têtes de dépréciation :

```
$ curl -i -u client@gmail.com:client1234 http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json

[{"id":1,"user_id":3,"statut":"livree","adresse":"Lot II A 12, Antananarivo","total":59000,"cree_le":"2026-12-03 08:05:51","client_email":"client@gmail.com"}, ...]

$ curl -i -u client@gmail.com:client1234 http://localhost:8000/api/v1/commandes/3
HTTP/1.1 200 OK

{"id":3,"user_id":3,"statut":"en_attente","adresse":"Lot II A 12, Antananarivo","total":39000,"cree_le":"2026-12-15 08:05:51","client_email":"client@gmail.com"}

$ curl -i -X POST -u client@gmail.com:client1234 -H "Content-Type: application/json" \
    -d '{"adresse":"Lot IVG 12, Analakely","lignes":[{"produit_id":1,"quantite":2}]}' http://localhost:8000/api/v1/commandes
HTTP/1.1 201 Created
Location: /api/v1/commandes/5

{"id":5,"user_id":3,"statut":"en_attente","adresse":"Lot IVG 12, Analakely","total":50000,"cree_le":"2026-12-15 08:10:02","client_email":"client@gmail.com"}

$ curl -i -X PUT -u admin@gmail.com:admin1234 -H "Content-Type: application/json" \
    -d '{"statut":"expediee"}' http://localhost:8000/api/v1/commandes/3
HTTP/1.1 200 OK

{"id":3,"user_id":3,"statut":"expediee","adresse":"Lot II A 12, Antananarivo","total":39000,"cree_le":"2026-12-15 08:05:51","client_email":"client@gmail.com"}

$ curl -i -X DELETE -u client@gmail.com:client1234 http://localhost:8000/api/v1/commandes/5
HTTP/1.1 204 No Content

$ curl -i -u client@gmail.com:client1234 http://localhost:8000/api/v1/commandes/99999
HTTP/1.1 404 Not Found

{"erreur":"Commande introuvable"}

$ curl -i -X POST -u client@gmail.com:client1234 -H "Content-Type: application/json" \
    -d '{"adresse":"","lignes":[]}' http://localhost:8000/api/v1/commandes
HTTP/1.1 400 Bad Request

{"erreur":"adresse : Indiquez une adresse de livraison complète (au moins 10 caractères)."}
```

---

## 5. Différences entre la v1 et la v2

| # | Changement | v1 | v2 |
|---|---|---|---|
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` et `{...}` | `{"data": [...], "meta": {...}}` et `{"data": {...}}` |
| 2 | Nom du champ date | `cree_le` | `date_commande` |
| 3 | Forme du montant | `"total": 39000` | `"montant": {"valeur": 39000, "devise": "MGA"}` |
| 4 | Pagination | aucune | `?page=1&limite=10` et `meta` |
| 5 | Filtre | aucun | `?statut=en_attente` |
| 6 | Format d'erreur | `{"erreur": "champ : message"}` | `{"erreur": {"code": "...", "message": "...", "champs": {...}}}` |
| — | Client | `user_id` et `client_email` | `client` (l'adresse e-mail) |

---

## 6. Calendrier

| Date | Étape |
|---|---|
| 15 décembre 2026 | La v2 est disponible. La v1 est **dépréciée** : chaque réponse porte `Deprecation: true` |
| 30 juin 2027 | **Retrait** de la v1 (date de l'en-tête `Sunset`). Ensuite, `/api/v1/...` répondra `404` |

---

## 7. Passer de la v1 à la v2

1. Remplacez `/api/v1/` par `/api/v2/` dans les adresses.
2. Lisez la liste dans `reponse.data`, et une commande dans `reponse.data` aussi.
3. Remplacez `total` par `montant.valeur`, `cree_le` par `date_commande`, `client_email` par `client`.
4. La liste n'a plus que 10 commandes par page : suivez `meta.total` et le paramètre `page`.
5. Pour les erreurs, lisez `erreur.code` et `erreur.champs` au lieu du texte de `erreur`.

---

## 8. Tests

| Commande | Ce qu'elle vérifie |
|---|---|
| `bash tests/v1.sh` | Refait 12 appels sur la v1 (base neuve, port 8001) et compare avec `tests/reference/v1/` : la v1 ne doit pas changer d'un octet |
| `bash tests/v2.sh` | Pareil pour la v2 (`tests/reference/v2/`) |
| `composer test` | Tests PHPUnit, dont `tests/Unit/Api/` |

`bash tests/v1.sh reference` enregistre une nouvelle référence : à faire seulement quand un changement est voulu.

---

## 9. Pourquoi plusieurs versions ?

Des programmes que nous ne contrôlons pas (une page Vue, une application mobile, le script d'un partenaire) utilisent l'API v1. Si le format de la réponse change, ils tombent en panne. Nous classons donc chaque changement :

- **compatible** : un client existant continue de marcher sans rien changer (exemple : un champ en plus) ;
- **cassant** : un client existant peut tomber en panne (exemple : un champ renommé).

Un changement cassant ne va jamais dans la v1 : il va dans une nouvelle version.

### Choix : la version dans l'adresse

| Stratégie | Exemple | Notre avis |
|---|---|---|
| **Dans l'URL** (choisie) | `/api/v2/commandes` | Visible, et on la teste dans le navigateur ou avec curl sans rien ajouter |
| En-tête | `Accept: application/vnd.boutique.v2+json` | L'adresse ne change pas, mais la version est cachée et plus dure à tester |
| Paramètre | `/api/commandes?version=2` | Simple, mais la version se mélange avec les filtres (`?statut=…`) |
