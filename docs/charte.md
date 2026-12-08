# Charte graphique · Flight-App Boutique

Une seule page pour que tous les écrans se ressemblent. Les styles sont dans [app/views/layout/header.php](../app/views/layout/header.php).

## Logo

Un sac de courses bleu, suivi du nom « Flight-App · Boutique ». Il est dessiné en SVG dans le menu, donc il n'y a aucune image à télécharger. Il ramène toujours à l'accueil.

## Couleurs

| Rôle | Couleur | Utilisation |
|---|---|---|
| Couleur principale | Bleu `#2563eb` | Logo, liens, bouton principal (« Rechercher », « Valider la commande ») |
| Couleur d'accent | Rouge `#dc2626` | Actions qui suppriment, erreurs, champ mal rempli |
| Texte | Gris foncé `#1f2937` | Tout le texte (contraste 14,7:1 sur blanc) |
| Texte secondaire | Gris `#6b7280` | Aides, fil d'Ariane, dates (contraste 4,5:1) |
| Fond | Gris très clair `#f6f7f9`, cartes blanches `#ffffff` | Fond de page et blocs |
| Succès | Fond vert clair `#f0fdf4` | Message « Succès : … » |

## Police

Police du système (`system-ui`, « Segoe UI », Roboto) : rien à télécharger et lisible partout. Titre de page : 1,5 rem, en gras. Texte : taille normale.

## Composants

- **Boutons (3 niveaux maximum)** : bleu plein = action principale ; blanc avec bordure = action secondaire ; rouge = suppression.
- **Carte** : bloc blanc à coins arrondis pour chaque partie de page.
- **Badge** : petite étiquette arrondie (statut d'une commande, stock). Le badge rouge clair signale une rupture.
- **Tableaux** : une ligne fine entre chaque ligne ; les colonnes triables ont un titre souligné.
- **Champs** : bordure grise ; bordure rouge et message en dessous en cas d'erreur.

## Ton des messages

- On vouvoie l'utilisateur, avec des phrases courtes.
- On dit ce qui s'est passé, puis quoi faire : « Indiquez une adresse de livraison complète (au moins 10 caractères). »
- Jamais de mot technique (pas de « SQL », « exception », « 500 ») : « Une erreur est survenue. Réessayez dans quelques instants. »
- Chaque message commence par « Succès : » (avec ✓) ou « Erreur : » (avec ⚠), pour ne pas compter seulement sur la couleur.

## Téléphone

En dessous de 640 px de large :
- les filtres sont l'un sous l'autre ;
- le catalogue a 2 cartes par ligne ;
- un grand tableau défile sur le côté, au lieu de dépasser de l'écran ;
- les boutons sont plus hauts, pour être faciles à toucher.
