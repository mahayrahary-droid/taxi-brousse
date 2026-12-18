#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
WORK_DIR="$(mktemp -d /tmp/taxi-brousse-v2-XXXXXX)"
SERVER_PID=""

cleanup() {
    if [ -n "$SERVER_PID" ] && kill -0 "$SERVER_PID" 2>/dev/null; then
        kill "$SERVER_PID" 2>/dev/null || true
        wait "$SERVER_PID" 2>/dev/null || true
    fi
    rm -rf "$WORK_DIR"
}
trap cleanup EXIT

fail() {
    echo "ÉCHEC: $1" >&2
    exit 1
}

mkdir -p "$WORK_DIR/public" "$WORK_DIR/database"
cp -a "$ROOT_DIR/app" "$ROOT_DIR/api" "$ROOT_DIR/public" "$ROOT_DIR/vendor" "$WORK_DIR/"
cp "$ROOT_DIR/database/schema.sql" "$WORK_DIR/database/schema.sql"

TEST_DB="$WORK_DIR/database/taxi_brousse.sqlite"
sqlite3 "$TEST_DB" < "$WORK_DIR/database/schema.sql" >/dev/null
sqlite3 "$TEST_DB" <<'SQL'
PRAGMA foreign_keys = ON;
INSERT INTO clients (id, nom, email) VALUES
    (1, 'Client Test V2 A', 'client.a@example.test'),
    (2, 'Client Test V2 B', 'client.b@example.test');
INSERT INTO categories (id, nom) VALUES (1, 'Trajets test');
INSERT INTO produits (id, categorie_id, nom, prix, date_depart, places_totales, actif) VALUES
    (1, 1, 'Trajet test', 12500, '2030-01-01 08:00:00', 10, 1);
INSERT INTO commandes (id, client_id, date_commande, date_limite_paiement, statut) VALUES
    (1, 1, '2026-01-15 10:00:00', NULL, 'en_attente'),
    (2, 2, '2026-01-16 11:30:00', NULL, 'confirmee'),
    (3, 1, '2026-01-17 12:00:00', NULL, 'annulee');
INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire) VALUES
    (1, 1, 2, 12500),
    (2, 1, 1, 30000),
    (3, 1, 1, 5000);
SQL

PORT="$(php -r '$s = stream_socket_server("tcp://127.0.0.1:0", $errno, $errstr); if (!$s) { fwrite(STDERR, $errstr); exit(1); } $name = stream_socket_get_name($s, false); echo substr($name, strrpos($name, ":") + 1); fclose($s);')"
ROOT_URL="http://127.0.0.1:${PORT}"
BASE_URL="${ROOT_URL}/api/v2"

php -S "127.0.0.1:${PORT}" -t "$WORK_DIR/public" "$WORK_DIR/public/index.php" \
    >"$WORK_DIR/server.log" 2>&1 &
SERVER_PID=$!

for _ in $(seq 1 50); do
    if curl -sS -o /dev/null "$BASE_URL/commandes" 2>/dev/null; then
        break
    fi
    if ! kill -0 "$SERVER_PID" 2>/dev/null; then
        cat "$WORK_DIR/server.log" >&2
        fail "le serveur de test v2 n'a pas démarré"
    fi
    sleep 0.1
done

LAST_HEADERS=""

call() {
    local name="$1"
    local method="$2"
    local path="$3"
    local payload="${4:-}"
    local expected_code="$5"
    local base_url="${6:-$BASE_URL}"
    local accept_header="${7:-}"
    local body="$WORK_DIR/${name}.json"
    local headers="$WORK_DIR/${name}.headers"
    local curl_args=(
        -sS
        -X "$method"
        -o "$body"
        -D "$headers"
        -w "%{http_code}"
    )

    if [ -n "$payload" ]; then
        curl_args+=(-H "Content-Type: application/json" --data "$payload")
    fi
    if [ -n "$accept_header" ]; then
        curl_args+=(-H "Accept: ${accept_header}")
    fi

    local code
    code="$(curl "${curl_args[@]}" "${base_url}${path}")"
    if [ "$code" != "$expected_code" ]; then
        fail "${name}: HTTP ${code}, attendu ${expected_code} (corps : $(cat "$body"))"
    fi
    LAST_HEADERS="$(cat "$headers")"
    echo "OK ${name}: HTTP ${code}"
}

call_root() {
    local name="$1"
    local method="$2"
    local path="$3"
    local payload="${4:-}"
    local expected_code="$5"
    local accept_header="${6:-}"
    call "$name" "$method" "$path" "$payload" "$expected_code" "$ROOT_URL" "$accept_header"
}

assert_header_contains() {
    local file="$1"
    local needle="$2"
    local label="$3"
    if ! grep -qiF -- "$needle" "$WORK_DIR/${file}.headers"; then
        echo "En-têtes reçus pour ${file} :" >&2
        cat "$WORK_DIR/${file}.headers" >&2
        fail "${label}: en-tête « ${needle} » absent"
    fi
}

assert_header_absent() {
    local file="$1"
    local name="$2"
    local label="$3"
    if grep -qiE "^${name}:" "$WORK_DIR/${file}.headers"; then
        echo "En-têtes reçus pour ${file} :" >&2
        cat "$WORK_DIR/${file}.headers" >&2
        fail "${label}: en-tête ${name} ne doit pas être présent"
    fi
}

assert_json() {
    local file="$1"
    local expression="$2"
    local label="$3"
    if ! jq -e "$expression" "$WORK_DIR/${file}.json" >/dev/null; then
        echo "Corps reçu pour ${file} : $(cat "$WORK_DIR/${file}.json")" >&2
        fail "assertion JSON échouée pour ${label}"
    fi
}

# Liste + structure data/meta + en-têtes v2 sans dépréciation.
call "liste" "GET" "/commandes" "" "200"
assert_json "liste" 'has("data") and has("meta") and (.data | type) == "array" and (.data | length) == 3 and .meta == {"page":1,"limite":10,"total":3}' "liste enveloppée"
assert_json "liste" '.data[0] | (.id | type) == "number" and .id == 1 and .client_id == 1 and .montant == {"valeur":25000,"devise":"MGA"} and .statut == "en_attente" and .date_commande == "2026-01-15 10:00:00" and (has("date_cmd") | not)' "premier élément et transformations"
assert_header_contains "liste" "X-API-Version: 2" "X-API-Version v2"
assert_header_absent "liste" "Deprecation" "absence Deprecation sur v2"
assert_header_absent "liste" "Sunset" "absence Sunset sur v2"
assert_header_absent "liste" "Link" "absence Link sur v2"
if ! grep -Eq '"id":1[,}]' "$WORK_DIR/liste.json"; then
    fail "l'identifiant v2 doit être un entier JSON"
fi

# Pagination.
call "pagination" "GET" "/commandes?page=2&limite=1" "" "200"
assert_json "pagination" '.meta == {"page":2,"limite":1,"total":3} and (.data | length) == 1 and .data[0].id == 2' "pagination page 2"

# Filtre par statut.
call "filtre" "GET" "/commandes?statut=confirmee&page=1&limite=10" "" "200"
assert_json "filtre" '.meta.total == 1 and (.data | length) == 1 and .data[0].id == 2 and .data[0].statut == "confirmee" and .data[0].montant == {"valeur":30000,"devise":"MGA"}' "filtre statut"

# Consultation d'une commande.
call "une" "GET" "/commandes/1" "" "200"
assert_json "une" '(has("data") and (.data | type) == "object") and .data.id == 1 and .data.montant == {"valeur":25000,"devise":"MGA"}' "consultation v2"

# 404 structuré.
call "404" "GET" "/commandes/999999" "" "404"
assert_json "404" '.erreur.code == "INTROUVABLE" and .erreur.message == "Commande introuvable"' "404 structuré"

# Création.
call "creation" "POST" "/commandes" \
    '{"client_id":1,"date_commande":"2026-02-01","statut":"en_attente"}' "201"
CREATED_ID="$(jq -r '.data.id' "$WORK_DIR/creation.json")"
if [ -z "$CREATED_ID" ] || [ "$CREATED_ID" = "null" ]; then
    fail "identifiant créé absent"
fi
assert_json "creation" '(.data.id | type) == "number" and .data.client_id == 1 and .data.montant == {"valeur":0,"devise":"MGA"} and .data.date_commande == "2026-02-01 00:00:00" and .data.statut == "en_attente"' "création v2"
if ! printf '%s\n' "$LAST_HEADERS" | grep -qi "^Location: /api/v2/commandes/${CREATED_ID}"; then
    fail "en-tête Location v2 incorrect"
fi

# Validation 400 structurée avec détail par champ.
call "validation" "POST" "/commandes" \
    '{"client_id":"","date_commande":"2026-13-99","statut":"faux"}' "400"
assert_json "validation" '.erreur.code == "VALIDATION" and (.erreur.message | type) == "string" and (.erreur.champs | type) == "object" and .erreur.champs.client_id == "obligatoire" and (.erreur.champs.date_commande | type) == "string" and (.erreur.champs.statut | type) == "string"' "validation multi-champs v2"

# JSON invalide : champs doit être un objet vide.
call "json_invalide" "POST" "/commandes" '{' "400"
assert_json "json_invalide" '.erreur.code == "VALIDATION" and (.erreur.champs | type) == "object"' "JSON invalide v2"
if ! grep -q '"champs":{}' "$WORK_DIR/json_invalide.json"; then
    fail "les champs vides doivent être sérialisés en objet JSON"
fi

# Validation des paramètres de pagination.
call "pagination_invalide" "GET" "/commandes?page=0&limite=101" "" "400"
assert_json "pagination_invalide" '.erreur.code == "VALIDATION" and (.erreur.champs.page | type) == "string" and (.erreur.champs.limite | type) == "string"' "pagination invalide v2"

# Modification.
call "modification" "PUT" "/commandes/${CREATED_ID}" \
    '{"statut":"confirmee","date_commande":"2026-02-02"}' "200"
assert_json "modification" '.data.id == '"${CREATED_ID}"' and .data.statut == "confirmee" and .data.date_commande == "2026-02-02 00:00:00"' "modification v2"

# Suppression.
call "suppression" "DELETE" "/commandes/${CREATED_ID}" "" "204"
if [ -s "$WORK_DIR/suppression.json" ]; then
    fail "le corps 204 v2 doit être vide"
fi
call "suppression_verification" "GET" "/commandes/${CREATED_ID}" "" "404"
assert_json "suppression_verification" '.erreur.code == "INTROUVABLE"' "commande supprimée absente"

# Route v2 inconnue : erreur JSON structurée.
call "route_inconnue" "GET" "/inconnue" "" "404"
assert_json "route_inconnue" '.erreur.code == "INTROUVABLE" and .erreur.message == "Route introuvable"' "404 route v2"

# Méthode non autorisée.
call "methode_non_autorisee" "PATCH" "/commandes" '{}' "405"
assert_json "methode_non_autorisee" '.erreur.code == "METHODE_NON_AUTORISEE" and (.erreur.message | type) == "string"' "405 v2"

# Route GET /api : versions disponibles et états.
call_root "api_versions" "GET" "/api" "" "200"
assert_json "api_versions" '
    (.versions | type) == "array"
    and (.versions | map(select(.version == "v1" and .url == "/api/v1" and .etat == "dépréciée")) | length) == 1
    and (.versions | map(select(.version == "v2" and .url == "/api/v2" and .etat == "stable")) | length) == 1
' "liste des versions"
assert_header_contains "api_versions" "X-API-Version: 2" "X-API-Version sur /api"

# Version inexistante : 404 JSON.
call_root "version_inexistante" "GET" "/api/v9/commandes" "" "404"
assert_json "version_inexistante" '.erreur == "Route introuvable"' "404 version inexistante"

# Négociation par Accept : v2 explicite.
call_root "accept_v2" "GET" "/api/commandes" "" "200" "application/vnd.taxi-brousse.v2+json"
assert_json "accept_v2" 'has("data") and has("meta") and (.data | length) == 3 and .data[0].montant == {"valeur":25000,"devise":"MGA"}' "négociation Accept v2"
assert_header_contains "accept_v2" "X-API-Version: 2" "X-API-Version négociation v2"
assert_header_contains "accept_v2" "Vary: Accept" "Vary Accept"
assert_header_absent "accept_v2" "Deprecation" "absence Deprecation négociation v2"

# Négociation par Accept : v1 explicite, avec en-têtes de dépréciation.
call_root "accept_v1" "GET" "/api/commandes" "" "200" "application/vnd.taxi-brousse.v1+json"
assert_json "accept_v1" 'type == "array" and length == 3 and .[0].id == 1 and .[0].montant == null' "négociation Accept v1"
assert_header_contains "accept_v1" "Deprecation: true" "Deprecation négociation v1"
assert_header_contains "accept_v1" "Sunset: Wed, 30 Jun 2027 23:59:59 GMT" "Sunset négociation v1"
assert_header_contains "accept_v1" 'Link: </api/v2>; rel="successor-version"' "Link négociation v1"
assert_header_contains "accept_v1" "Vary: Accept" "Vary Accept v1"

# Négociation par Accept : qualité et version inconnue.
call_root "accept_priorite" "GET" "/api/commandes" "" "200" "application/vnd.taxi-brousse.v1+json;q=0.5, application/vnd.taxi-brousse.v2+json;q=1"
assert_json "accept_priorite" 'has("data") and has("meta")' "négociation Accept priorité q"
call_root "accept_inconnu" "GET" "/api/commandes" "" "406" "application/vnd.taxi-brousse.v9+json"
assert_json "accept_inconnu" '.erreur.code == "NEGOCIATION_IMPOSSIBLE" and (.erreur.message | type) == "string"' "négociation Accept version inconnue"

echo "Tests v2 réussis."
