#!/bin/bash
# Test de non-régression de l'API v1 (TP webservices, partie 7).
#   bash tests/v1.sh reference   enregistre les réponses de référence (une seule fois, avant la v2)
#   bash tests/v1.sh             refait les mêmes appels et compare avec la référence (diff)
VERSION=v1
source "$(dirname "$0")/api_commun.sh" "$1"
A=/api/v1/commandes

appel 01_liste client GET $A
appel 02_une client GET $A/3
appel 03_introuvable client GET $A/99999
appel 04_route_inconnue client GET /api/v1/inconnu
appel 05_creation client POST $A '{"adresse":"Lot IVG 12, Analakely","lignes":[{"produit_id":1,"quantite":2}]}'
appel 06_validation client POST $A '{"adresse":"","lignes":[]}'
appel 07_modification admin PUT $A/3 '{"statut":"expediee"}'
appel 08_modification_interdite client PUT $A/2 '{"statut":"livree"}'
appel 09_suppression client DELETE $A/5
appel 10_suppression_impossible client DELETE $A/1
appel 11_liste_admin admin GET $A
appel 12_sans_connexion aucun GET $A

comparer "$1"
