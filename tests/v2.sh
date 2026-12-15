#!/bin/bash
# Appels de l'API v2 (TP webservices, partie 7).
#   bash tests/v2.sh reference   enregistre les réponses de référence
#   bash tests/v2.sh             refait les mêmes appels et compare avec la référence (diff)
VERSION=v2
source "$(dirname "$0")/api_commun.sh" "$1"
A=/api/v2/commandes

appel 01_liste_page client GET "$A?page=1&limite=2"
appel 02_liste_page2 client GET "$A?page=2&limite=2"
appel 03_liste_filtre client GET "$A?statut=en_attente"
appel 04_filtre_invalide client GET "$A?statut=payee"
appel 05_une client GET $A/3
appel 06_introuvable client GET $A/99999
appel 07_route_inconnue client GET /api/v2/inconnu
appel 08_creation client POST $A '{"adresse":"Lot IVG 12, Analakely","lignes":[{"produit_id":1,"quantite":2}]}'
appel 09_validation client POST $A '{"adresse":"Tana","lignes":[{"produit_id":1,"quantite":0}]}'
appel 10_modification admin PUT $A/3 '{"statut":"expediee"}'
appel 11_suppression client DELETE $A/5
appel 12_sans_connexion aucun GET $A

comparer "$1"
