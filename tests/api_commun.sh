#!/bin/bash
# Partie commune de tests/v1.sh et tests/v2.sh (TP webservices).
# Lance le site sur une base de test neuve (schema.sql + seed.sql), se connecte en client et en admin,
# puis chaque appel est enregistré dans un fichier : 1re ligne = code HTTP, ensuite le corps de la réponse.
# Les dates sont remplacées par <date> : elles changent à chaque lancement.

cd "$(dirname "$0")/.." || exit 1
PORT=${PORT:-8001}
B=http://localhost:$PORT
SORTIES=tests/sorties
mkdir -p $SORTIES

if [ "$1" = "reference" ]; then
    DOSSIER=tests/reference/$VERSION
else
    DOSSIER=$SORTIES/$VERSION
fi
rm -rf "$DOSSIER" && mkdir -p "$DOSSIER"

# Base de test neuve, à côté des sorties (jamais la vraie base)
BASE=$SORTIES/$VERSION.sqlite
rm -f $BASE
php -r '$db = new PDO("sqlite:" . $argv[1]); $db->exec(file_get_contents("schema.sql")); $db->exec(file_get_contents("seed.sql"));' $BASE
DB_DRIVER=sqlite DB_SQLITE_PATH=$BASE php -S localhost:$PORT -t public > $SORTIES/serveur_$VERSION.log 2>&1 &
SERVEUR=$!
trap 'kill $SERVEUR 2>/dev/null' EXIT
for i in $(seq 1 20); do curl -s -o /dev/null $B/login && break; sleep 0.3; done

# connecter fichier_cookies email mot_de_passe -> écrit le jeton CSRF de la session connectée
connecter() {
    : > "$1"
    local jeton
    jeton=$(curl -s -c "$1" -b "$1" $B/login | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
    curl -s -o /dev/null -c "$1" -b "$1" --data-urlencode "_csrf=$jeton" -d "email=$2" -d "password=$3" $B/login
    # Le jeton change à la connexion : on relit celui de la page d'accueil
    curl -s -c "$1" -b "$1" $B/ | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'
}
CLIENT=$SORTIES/cookies_client_$VERSION.txt
ADMIN=$SORTIES/cookies_admin_$VERSION.txt
JETON_CLIENT=$(connecter $CLIENT client@gmail.com client1234)
JETON_ADMIN=$(connecter $ADMIN admin@gmail.com admin1234)

# appel nom qui(client|admin|aucun) VERBE chemin [corps JSON]
appel() {
    local nom=$1 qui=$2 verbe=$3 chemin=$4 corps=$5 cookies=/dev/null jeton=''
    [ "$qui" = client ] && cookies=$CLIENT && jeton=$JETON_CLIENT
    [ "$qui" = admin ] && cookies=$ADMIN && jeton=$JETON_ADMIN
    local args=(-s -b "$cookies" -X "$verbe" -o "$SORTIES/corps.tmp" -D "$SORTIES/entetes.tmp" -w '%{http_code}' -H "X-CSRF-Token: $jeton")
    [ -n "$corps" ] && args+=(-H 'Content-Type: application/json' -d "$corps")
    local code
    code=$(curl "${args[@]}" "$B$chemin")
    {
        echo "HTTP $code"
        grep -i '^Location:' "$SORTIES/entetes.tmp" | tr -d '\r'
        sed -E 's/[0-9]{4}-[0-9]{2}-[0-9]{2}( [0-9]{2}:[0-9]{2}:[0-9]{2})?/<date>/g' "$SORTIES/corps.tmp"
        echo
    } > "$DOSSIER/$nom.txt"
    echo "$verbe $chemin ($qui) -> $code"
}

# À la fin de v1.sh / v2.sh : comparer avec la référence
comparer() {
    rm -f $SORTIES/corps.tmp $SORTIES/entetes.tmp $CLIENT $ADMIN
    if [ "$1" = "reference" ]; then
        echo "Référence enregistrée dans tests/reference/$VERSION"
        return 0
    fi
    if diff -r tests/reference/$VERSION "$DOSSIER"; then
        echo "OK : les réponses $VERSION sont identiques à la référence"
    else
        echo "ÉCHEC : les réponses $VERSION ont changé (voir les différences ci-dessus)"
        return 1
    fi
}
