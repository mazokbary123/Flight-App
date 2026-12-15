# API des commandes

## Pourquoi plusieurs versions ?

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
