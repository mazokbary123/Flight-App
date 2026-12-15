# Suivi — TP Webservices REST avec versions

**Binôme** : ETU004173 / ETU004043
**Classe / promotion** : P18
**Dépôt Git** : https://github.com/mazokbary123/Flight-App

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 20 | ebcb0df |
| 1 | Isoler le modèle | Fait | 10 | ebcb0df (rien a changer) |
| 2 | Première route API v1 | Fait | 15 | 098fc67 |
| 3 | Codes HTTP et erreurs JSON | Fait | 10 | ee0585a |
| 4 | POST, PUT, DELETE | Fait | 25 | 84f78dc |
| 5 | Validation et format d'erreur v1 | Fait | 15 | 4ac29b4 |
| 6 | Pourquoi versionner (exercice) | Fait | 15 | 1490175 |
| 7 | Version 2 | Fait | 30 | 3e6fc0d |
| 8 | Dépréciation de la v1 | Fait | 10 | 37a78ad |
| 9 | Documentation | Fait | 15 | 50f515f |
| 10 | Facultatif | En cours | 10 | c1d4d71 |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
$ curl -i http://localhost:8000/api/v1/commandes
HTTP/1.1 401 Unauthorized
{"erreur":"Connexion requise."}

(il faut etre connecté, on donne l'email et le mot de passe avec -u)

$ curl -i -u client@gmail.com:client1234 http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
Content-Type: application/json

[{"id":1,"user_id":3,"statut":"livree","adresse":"Lot II A 12, Antananarivo","total":59000,"cree_le":"2026-12-03 08:21:45","client_email":"client@gmail.com"},{"id":2, ...}]

$ curl -i -u client@gmail.com:client1234 http://localhost:8000/api/v1/commandes/3
HTTP/1.1 200 OK
Content-Type: application/json

{"id":3,"user_id":3,"statut":"en_attente","adresse":"Lot II A 12, Antananarivo","total":39000,"cree_le":"2026-12-15 08:21:45","client_email":"client@gmail.com"}
```

### Partie 3 — 404 JSON

```
$ curl -i -u client@gmail.com:client1234 http://localhost:8000/api/v1/commandes/99999
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Commande introuvable"}

$ curl -i -u client@gmail.com:client1234 http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Route introuvable"}
```

### Partie 4 — POST / PUT / DELETE

```
$ curl -i -X POST -u client@gmail.com:client1234 -H "Content-Type: application/json" \
    -d '{"adresse":"Lot IVG 12, Analakely","lignes":[{"produit_id":1,"quantite":2}]}' http://localhost:8000/api/v1/commandes
HTTP/1.1 201 Created
Location: /api/v1/commandes/5

{"id":5,"user_id":3,"statut":"en_attente","adresse":"Lot IVG 12, Analakely","total":50000, ...}

$ curl -i -X PUT -u admin@gmail.com:admin1234 -H "Content-Type: application/json" \
    -d '{"statut":"expediee"}' http://localhost:8000/api/v1/commandes/5
HTTP/1.1 200 OK

{"id":5,"user_id":3,"statut":"expediee", ...}

$ curl -i -X DELETE -u client@gmail.com:client1234 http://localhost:8000/api/v1/commandes/3
HTTP/1.1 204 No Content

PUT sur 99999 -> 404, DELETE sur 99999 -> 404, DELETE d'une commande deja livrée -> 409
Sur la page /commandes on voit la commande 5 "Expédiée" et la 3 "Annulée".
```

### Partie 5 — Validation (400)

```
$ curl -i -X POST -u client@gmail.com:client1234 -H "Content-Type: application/json" \
    -d '{"adresse":"","lignes":[]}' http://localhost:8000/api/v1/commandes
HTTP/1.1 400 Bad Request
Content-Type: application/json

{"erreur":"adresse : Indiquez une adresse de livraison complète (au moins 10 caractères)."}
```

### Partie 7 — Liste v2 avec pagination et filtre

```
$ curl -i -u client@gmail.com:client1234 "http://localhost:8000/api/v2/commandes?page=1&limite=2&statut=en_attente"
HTTP/1.1 200 OK
Content-Type: application/json

{"data":[{"id":4,"client":"client@gmail.com","montant":{"valeur":20000,"devise":"MGA"},"statut":"en_attente","adresse":"Lot II A 12, Antananarivo","date_commande":"2026-12-10 08:21:45"}],"meta":{"page":1,"limite":2,"total":1}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
$ curl -i -u client@gmail.com:client1234 http://localhost:8000/api/v1/commandes | head -n 12
HTTP/1.1 200 OK
...
X-API-Version: 1
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json

(sur /api/v2/commandes il n'y a pas ces en-têtes, et /api/v9/commandes donne 404 en JSON)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Le client qui ne connait pas ce champ l'ignore simplement. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Le client cherche toujours `date_cmd` et ne le trouve plus. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le client attend un nombre et il reçoit un objet. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Si on ne met pas le paramètre la réponse est la meme qu'avant. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | La boucle du client sur la liste ne marche plus. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Le client recoit une erreur alors qu'avant il avait `200` et `[]`. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie `200` avec `[]`. Oui c'est du JSON valide, c'est un tableau vide. On l'a essayé sur une copie de la base après avoir vidé la table `commande`.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce que la v1 et la v2 appellent le meme modèle `Commande` (`lister`, `compter`, `trouverPour`...). Le modèle savait deja filtrer par statut et faire la pagination pour la page web. C'est seulement le présentateur qui change la forme du JSON.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Dans la méthode `valider()` du modèle `app/Model/Boutique/Commande.php`. Un seul fichier, et la règle marche pour le formulaire du site, la v1 et la v2.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le filtre `?statut=` car il est facultatif. On ne l'a pas fait car la v1 ne doit plus changer (elle est dépréciée et le test `tests/v1.sh` doit donner exactement les memes réponses).

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | oui | |
| Un élément | oui | |
| Élément inexistant (404) | oui | |
| Création | oui | |
| Validation (400) | oui | |
| Suppression | oui | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 2 | `curl -i http://localhost:8000/api/v1/commandes` répondait `401` car notre site demande d'etre connecté | On a ajouté la connexion avec `curl -u email:motdepasse` (commit fb4212c) |
| 4 | Chez nous une commande vient du panier (le total est calculé) et on ne supprime jamais une commande | `POST` reçoit l'adresse et les lignes de produits, `PUT` change seulement le statut et `DELETE` annule la commande |
| 7 | Le `diff` de `tests/v1.sh` ne marchait jamais car les dates changent a chaque fois | On remplace les dates par `<date>` avant de comparer |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 2 à 5 | Assistant IA de programmation (agent dans VS Code) | Aide pour écrire les routes `/api/v1/commandes` (GET, POST, PUT, DELETE) en réutilisant notre modèle `Commande`, et pour choisir les bons codes HTTP | Adaptée : code proposé par l'IA, relu et adapté à nos règles (DELETE annule la commande) | Tests PHPUnit et curl |
| 7 et 8 | Assistant IA de programmation (agent dans VS Code) | Aide pour comprendre les présentateurs, écrire le script `tests/v1.sh` et ajouter les en-têtes de dépréciation | Adaptée : code proposé par l'IA, relu par nous | `bash tests/v1.sh` (identique), curl -i |
| 9 | Assistant IA de programmation (agent dans VS Code) | Aide pour rédiger `docs/API.md` | Adaptée, on a simplifié la partie connexion | On a essayé les commandes de la doc |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

Pour la partie 2, l'IA a proposé une API sur les produits (`/api/v1/produits`) au lieu des commandes comme dans le TP. On l'a vu en relisant l'adresse et on a redemandé de l'aide pour la faire avec les commandes.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| ETU004173 | 0, 5, 6, 7, 8 et 9 | 1 à 4 (essais avec curl) |
| ETU004043 | 1 à 4 (premier essai) et 10 | 7 et 8 (lancement de `tests/v1.sh`) |

---

## 9. Bilan

**Trois notions retenues :**

1. Les codes HTTP : 201 pour une création (avec `Location`), 204 pour une suppression sans corps, 400 si les données sont fausses et 404 si ça n'existe pas.
2. Un changement compatible ne casse pas les anciens clients, un changement cassant doit aller dans une nouvelle version.
3. Le site, la v1 et la v2 utilisent le meme modèle, seul le présentateur change.

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

