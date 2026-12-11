# Note de recherche

Ce que nous avons cherché pendant le projet, ce que nous avons retenu, et où nous l'avons lu.
Pour chaque piste : la question, ce que nous avons compris, ce que nous avons fait dans Flight-App.

## 1. Garder la liste rapide avec beaucoup de produits (pagination)

**Question :** la liste reste-t-elle rapide avec 100 000 produits ?

**Ce que nous avons compris :** il ne faut jamais charger toute la table en PHP. La base trie et coupe elle-même avec `ORDER BY … LIMIT 12 OFFSET …`. Avec un index sur la colonne triée (`nom`, `prix`), la base trouve vite les lignes. Mais `OFFSET` oblige la base à parcourir puis jeter toutes les lignes avant la page demandée : plus la page est loin, plus c'est lent. La solution connue est la pagination « par clé » (*keyset*) : on demande les produits **après** le dernier produit affiché (`WHERE nom > 'dernier nom vu'`) au lieu de sauter N lignes.

**Ce que nous avons fait :** pagination dans la base avec `LIMIT`/`OFFSET` et index sur `nom`, `prix`, `categorie_id`. Mesure sur 100 000 produits : environ 50 ms pour la 1re page, environ 300 ms pour la page 5 000. Nous avons gardé `OFFSET` (assez rapide pour notre boutique, et on peut aller directement à une page). La pagination par clé reste une question pour l'enseignant.

**Sources :**
- SQLite, la commande SELECT (LIMIT et OFFSET) : https://www.sqlite.org/lang_select.html
- SQLite, utilisation des index par le planificateur de requêtes : https://www.sqlite.org/queryplanner.html
- Markus Winand, *Use The Index, Luke* : « We need tool support for keyset pagination » : https://use-the-index-luke.com/no-offset

## 2. Recherche avec délai de déclenchement

**Question :** comment lancer la recherche pendant la saisie sans envoyer une requête à chaque lettre ?

**Ce que nous avons compris :** c'est le principe du *debounce* : à chaque lettre on relance un minuteur (`setTimeout`) et on annule le précédent (`clearTimeout`). La recherche part seulement quand l'utilisateur arrête de taper pendant un court moment. `form.requestSubmit()` envoie le formulaire comme si on avait cliqué sur le bouton.

**Ce que nous avons fait :** 600 ms après la dernière lettre, le formulaire du catalogue (et celui des produits côté admin) est envoyé, seulement si le champ est vide ou a au moins 2 lettres. La recherche reste dans l'adresse (`?q=…`), donc le retour arrière et le rafraîchissement marchent. Le bouton « Rechercher » reste là si JavaScript est désactivé.

**Sources :**
- MDN, `setTimeout()` : https://developer.mozilla.org/fr/docs/Web/API/setTimeout
- MDN, `HTMLFormElement.requestSubmit()` : https://developer.mozilla.org/en-US/docs/Web/API/HTMLFormElement/requestSubmit
- MDN, glossaire « Debounce » : https://developer.mozilla.org/en-US/docs/Glossary/Debounce

## 3. Graphique du tableau de bord sans bibliothèque

**Question :** quel graphique pour les ventes, et faut-il une bibliothèque JavaScript ?

**Ce que nous avons compris :** pour une évolution dans le temps, on utilise des barres ou une courbe ; le camembert sert seulement à comparer des parts d'un tout. Une bibliothèque de graphiques ajoute du JavaScript à charger et doit respecter notre politique de sécurité (CSP). La balise HTML `<progress>` dessine déjà une barre proportionnelle à une valeur, sans JavaScript.

**Ce que nous avons fait :** « Ventes par jour » et « Commandes par statut » en barres horizontales avec `<progress max="…" value="…">`, le montant écrit à côté de chaque barre (on ne lit pas seulement la couleur). Pas de bibliothèque.

**Sources :**
- MDN, l'élément `<progress>` : https://developer.mozilla.org/fr/docs/Web/HTML/Element/progress
- Data to Viz, choisir un graphique selon la donnée : https://www.data-to-viz.com/

## 4. Sécurité : mots de passe, jeton de connexion, formulaires

**Question :** comment stocker les mots de passe, garder l'utilisateur connecté et protéger les formulaires ?

**Ce que nous avons compris :**
- Un mot de passe ne se stocke jamais en clair : `password_hash()` le hache avec un sel, `password_verify()` le compare.
- Le jeton de connexion (JWT) est signé avec un secret : si quelqu'un modifie le cookie, la signature ne correspond plus. Le cookie est `HttpOnly` (JavaScript ne peut pas le lire) et `SameSite`.
- Chaque formulaire `POST` contient un jeton CSRF : un autre site ne peut pas envoyer le formulaire à la place de l'utilisateur.
- La CSP interdit le JavaScript écrit dans les attributs (`onclick=`, `onchange=`) : il faut des balises `<script>` avec un *nonce*.

**Ce que nous avons fait :** tout cela, plus un blocage après 5 échecs de connexion en 15 minutes. Nous avons d'ailleurs trouvé un bug grâce à la CSP : le choix de la période du tableau de bord utilisait `onchange=` et ne marchait pas ; il est remplacé par un bouton « Afficher ».

**Sources :**
- PHP, `password_hash` : https://www.php.net/manual/fr/function.password-hash.php
- OWASP, *Password Storage Cheat Sheet* : https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html
- OWASP, *Cross-Site Request Forgery Prevention Cheat Sheet* : https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html
- MDN, Content Security Policy : https://developer.mozilla.org/fr/docs/Web/HTTP/CSP
- jwt.io, introduction aux JSON Web Tokens : https://jwt.io/introduction

## 5. Éviter le double envoi d'une commande

**Question :** que se passe-t-il si l'utilisateur clique deux fois ou rafraîchit après avoir commandé ?

**Ce que nous avons compris :** le modèle *Post/Redirect/Get* : après un `POST` réussi, le serveur redirige vers une page `GET`. Rafraîchir recharge alors la page `GET` et ne renvoie pas le formulaire. Le message de succès passe par la session (message flash) et s'affiche une seule fois.

**Ce que nous avons fait :** redirection après chaque formulaire, bouton désactivé pendant l'envoi, et la commande se fait dans une transaction : le panier vide ne peut pas créer une deuxième commande.

**Sources :**
- Wikipédia, *Post/Redirect/Get* : https://en.wikipedia.org/wiki/Post/Redirect/Get
- Documentation FlightPHP (requêtes, réponses, redirection) : https://docs.flightphp.com

## 6. Suppression logique

**Question :** comment supprimer un produit sans casser les anciennes commandes ?

**Ce que nous avons compris :** la suppression logique (*soft delete*) remplit une date (`supprime_le`) au lieu d'effacer la ligne ; toutes les listes doivent alors ajouter `WHERE supprime_le IS NULL`. Les clés étrangères empêchent d'effacer un produit encore utilisé par une ligne de commande.

**Ce que nous avons fait :** corbeille avec restauration, suppression définitive bloquée si le produit est dans une commande, journal de qui a fait quoi (`journal_action`).

**Sources :**
- SQLite, clés étrangères : https://www.sqlite.org/foreignkeys.html

## 7. Design : contraste et téléphone

**Question :** le texte est-il lisible, et le site marche-t-il sur un téléphone ?

**Ce que nous avons compris :** les règles d'accessibilité demandent un contraste d'au moins 4,5:1 pour le texte normal. Sur téléphone, la balise `<meta name="viewport">` et des règles CSS `@media (max-width: …)` adaptent la page ; un grand tableau peut défiler sur le côté au lieu de déborder.

**Ce que nous avons fait :** mesures avec l'outil WebAIM (texte 14,7:1, boutons bleus 5,2:1, texte gris 4,5:1), charte d'une page ([charte.md](charte.md)), captures d'écran à 375 px de large avant et après les corrections.

**Sources :**
- W3C, WCAG 2.1, critère 1.4.3 « Contraste (minimum) » : https://www.w3.org/WAI/WCAG21/Understanding/contrast-minimum.html
- WebAIM, *Contrast Checker* : https://webaim.org/resources/contrastchecker/
- MDN, les media queries : https://developer.mozilla.org/fr/docs/Web/CSS/CSS_media_queries/Using_media_queries

## 8. Perte de connexion et nouvel essai sans doublon

**Question :** que faire si le réseau est coupé pendant l'envoi d'un formulaire ?

**Ce que nous avons compris :** quand l'envoi échoue, le navigateur ne sait pas si le serveur a reçu la demande ou non : c'est peut-être seulement la réponse qui s'est perdue. Si on renvoie sans réfléchir, la demande peut être faite deux fois. La solution connue s'appelle la *clé d'idempotence* : le navigateur donne un numéro unique à l'envoi et garde le même quand il réessaie ; le serveur note les numéros déjà traités. Pour savoir si on est en ligne, `navigator.onLine` aide, mais il peut se tromper (connecté au Wi-Fi sans Internet) : il faut aussi attraper l'échec de l'envoi.

**Ce que nous avons fait :** les formulaires sont envoyés avec `fetch()`. En cas d'échec, la page ne change pas (la saisie reste), avec un message et un bouton « Réessayer ». La clé est gardée 24 heures dans la table `envoi_formulaire`.

**Sources :**
- MDN, `navigator.onLine` : https://developer.mozilla.org/fr/docs/Web/API/Navigator/onLine
- MDN, utiliser `fetch()` : https://developer.mozilla.org/fr/docs/Web/API/Fetch_API/Using_Fetch
- Stripe, *Idempotent requests* : https://docs.stripe.com/api/idempotent_requests

## Ce qui reste ouvert

- Pagination par clé pour les dernières pages d'une très longue liste.
- Faut-il donner plus de droits au gestionnaire (changer le statut d'une commande) ?
