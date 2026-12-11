# Modèle de données

Base SQLite. La structure est dans [schema.sql](../schema.sql), les données de test dans [seed.sql](../seed.sql).
Les deux fichiers recréent une base vide :

```bash
sqlite3 ecommerce.sqlite < schema.sql
sqlite3 ecommerce.sqlite < seed.sql
```

(`php runway migrate` donne le même résultat à partir du dossier `migrations/`.)

## Schéma

```mermaid
erDiagram
    user ||--o{ panier_ligne : "a dans son panier"
    user ||--o{ commande : "passe"
    user ||--o{ commande_historique : "change le statut"
    user ||--o{ journal_action : "fait une action sensible"
    user ||--o{ jeton_compte : "reçoit un lien"
    user ||--o| preference_utilisateur : "choisit"
    user ||--o{ envoi_formulaire : "envoie"
    categorie ||--o{ produit : "contient"
    produit ||--o{ panier_ligne : "est dans"
    produit ||--o{ commande_ligne : "est commandé dans"
    commande ||--|{ commande_ligne : "contient"
    commande ||--|{ commande_historique : "a un historique"

    user {
        int id PK
        text email UK
        text mot_de_passe_hash
        text role "client, gestionnaire ou admin"
        text nom
        text email_verifie_le "NULL = adresse pas vérifiée"
        text email_en_attente "nouvelle adresse à confirmer"
        text cree_le
    }
    preference_utilisateur {
        int id PK
        int user_id FK "UNIQUE : une ligne par compte"
        text langue "fr, mg ou en"
        int notifications "0 ou 1"
        text modifie_le
    }
    envoi_formulaire {
        int id PK
        int user_id FK
        text cle "UNIQUE avec user_id"
        text retour "page ouverte après l'envoi"
        text cree_le "effacé après 24 heures"
    }
    jeton_compte {
        int id PK
        int user_id FK
        text type "mot_de_passe ou email"
        text jeton_hash UK "hash, jamais le jeton"
        text email
        text expire_le
        text utilise_le "NULL = pas encore utilisé"
        text cree_le
    }
    demande_lien {
        int id PK
        text email
        text adresse_ip
        text cree_le
    }
    categorie {
        int id PK
        text nom UK
    }
    produit {
        int id PK
        int categorie_id FK
        text nom
        text description
        int prix "en Ariary, > 0"
        int stock ">= 0"
        text cree_le
        text modifie_le
        text supprime_le "NULL = visible, date = corbeille"
    }
    panier_ligne {
        int id PK
        int user_id FK
        int produit_id FK
        int quantite "> 0"
    }
    commande {
        int id PK
        int user_id FK
        text statut "en_attente, expediee, livree, annulee"
        text adresse
        int total "somme des lignes"
        text cree_le
    }
    commande_ligne {
        int id PK
        int commande_id FK
        int produit_id FK
        int quantite "> 0"
        int prix_unitaire "prix copié au moment de la commande"
    }
    commande_historique {
        int id PK
        int commande_id FK
        text ancien_statut "NULL à la création"
        text statut
        int auteur_id FK
        text cree_le
    }
    journal_action {
        int id PK
        text table_cible
        int ligne_id
        text action "connexion_echouee, suppression, changement_role..."
        int auteur_id FK "NULL si personne n'est connecté"
        text email "adresse de l'auteur à ce moment"
        text adresse_ip "connexion échouée seulement"
        text detail
        text cree_le
    }
    tentative_connexion {
        int id PK
        text email
        text adresse_ip
        int reussie
        text cree_le
    }
```

GitHub et VS Code (avec l'aperçu Markdown) dessinent ce schéma.

## Règles à retenir

| Règle | Où |
|---|---|
| Un client a une seule ligne de panier par produit | `UNIQUE (user_id, produit_id)` sur `panier_ligne` |
| Le prix d'une commande ne change pas si le produit change de prix | `commande_ligne.prix_unitaire` est copié à la commande |
| Le total d'une commande est la somme de ses lignes | calculé par `Commande::passerCommande()` |
| Un produit supprimé va dans la corbeille | `produit.supprime_le` rempli, la ligne reste |
| Suppression définitive impossible si le produit est dans une commande | `Produit::estDejaCommande()` |
| Une commande ou un compte n'est jamais effacé : les lignes liées ne peuvent pas rester seules | pas de bouton pour le faire. Attention : `ON DELETE CASCADE` est écrit dans le schéma, mais SQLite ne l'applique pas (clés étrangères non activées) |
| Un formulaire renvoyé après une coupure n'est enregistré qu'une fois | `UNIQUE (user_id, cle)` sur `envoi_formulaire` |
| Rôle, langue, statut : seulement des valeurs connues | contraintes `CHECK` |

`demande_lien` n'est liée à aucune table : elle limite les demandes de lien, même pour une adresse inconnue. `tentative_connexion` non plus : elle compte les échecs de connexion par e-mail et par adresse IP (blocage après 5 échecs en 15 minutes). La table `posts` vient du squelette FlightPHP et n'est pas utilisée par la boutique.
