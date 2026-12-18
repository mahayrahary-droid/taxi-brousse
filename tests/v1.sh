#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUTPUT_PREFIX="${V1_OUTPUT_PREFIX:-/tmp/v1}"
STAGE_PREFIX="${OUTPUT_PREFIX}.run"
WORK_DIR="$(mktemp -d /tmp/taxi-brousse-v1-XXXXXX)"
SERVER_PID=""

cleanup() {
    if [ -n "$SERVER_PID" ] && kill -0 "$SERVER_PID" 2>/dev/null; then
        kill "$SERVER_PID" 2>/dev/null || true
        wait "$SERVER_PID" 2>/dev/null || true
    fi
    rm -rf "$WORK_DIR"
    rm -f "${STAGE_PREFIX}"_*.json
}
trap cleanup EXIT

mkdir -p "$WORK_DIR/public" "$WORK_DIR/database"
cp -a "$ROOT_DIR/app" "$ROOT_DIR/api" "$ROOT_DIR/public" "$ROOT_DIR/vendor" "$WORK_DIR/"
cp "$ROOT_DIR/database/schema.sql" "$WORK_DIR/database/schema.sql"

TEST_DB="$WORK_DIR/database/taxi_brousse.sqlite"
sqlite3 "$TEST_DB" < "$WORK_DIR/database/schema.sql" >/dev/null
sqlite3 "$TEST_DB" <<'SQL'
PRAGMA foreign_keys = ON;
INSERT INTO clients (id, nom, email) VALUES
    (1, 'Client Test V1', 'client.v1@example.test'),
    (2, 'Client Test V2', 'client.v2@example.test');
INSERT INTO commandes (id, client_id, date_commande, date_limite_paiement, statut) VALUES
    (1, 1, '2026-01-15 10:00:00', NULL, 'en_attente'),
    (2, 2, '2026-01-16 11:30:00', NULL, 'confirmee');
SQL

PORT="$(php -r '$s = stream_socket_server("tcp://127.0.0.1:0", $errno, $errstr); if (!$s) { fwrite(STDERR, $errstr); exit(1); } $name = stream_socket_get_name($s, false); echo substr($name, strrpos($name, ":") + 1); fclose($s);')"
ROOT_URL="http://127.0.0.1:${PORT}"
BASE_URL="${ROOT_URL}/api/v1"

php -S "127.0.0.1:${PORT}" -t "$WORK_DIR/public" "$WORK_DIR/public/index.php" \
    >"$WORK_DIR/server.log" 2>&1 &
SERVER_PID=$!

for _ in $(seq 1 50); do
    if curl -sS -o /dev/null "$BASE_URL/commandes" 2>/dev/null; then
        break
    fi
    if ! kill -0 "$SERVER_PID" 2>/dev/null; then
        cat "$WORK_DIR/server.log" >&2
        echo "Le serveur de test v1 n'a pas démarré." >&2
        exit 1
    fi
    sleep 0.1
done

REQUEST_BODY="$WORK_DIR/response.json"
REQUEST_HEADERS="$WORK_DIR/headers.txt"

request() {
    local name="$1"
    local method="$2"
    local path="$3"
    local payload="${4:-}"
    local expected_code="$5"
    local base_url="${6:-$BASE_URL}"
    local target="${STAGE_PREFIX}_${name}.json"
    local curl_args=(
        -sS
        -X "$method"
        -o "$REQUEST_BODY"
        -D "$REQUEST_HEADERS"
        -w "%{http_code}"
    )

    if [ -n "$payload" ]; then
        curl_args+=(-H "Content-Type: application/json" --data "$payload")
    fi

    local code
    code="$(curl "${curl_args[@]}" "${base_url}${path}")"
    cp "$REQUEST_BODY" "$target"

    if [ "$code" != "$expected_code" ]; then
        echo "ÉCHEC ${name}: HTTP ${code}, attendu ${expected_code}" >&2
        echo "Réponse : $(cat "$REQUEST_BODY")" >&2
        exit 1
    fi

    LAST_HEADERS="$(cat "$REQUEST_HEADERS")"
    echo "OK ${name}: HTTP ${code}"
}

assert_header() {
    local name="$1"
    local needle="$2"
    local label="$3"
    if ! printf '%s\n' "$LAST_HEADERS" | grep -qiF -- "$needle"; then
        echo "ÉCHEC ${label}: en-tête « ${needle} » absent" >&2
        printf '%s\n' "$LAST_HEADERS" >&2
        exit 1
    fi
}

# En-têtes de dépréciation et de version sur la v1.
request "liste" "GET" "/commandes" "" "200"
assert_header "liste" "Deprecation: true" "Deprecation v1"
assert_header "liste" "Sunset: Wed, 30 Jun 2027 23:59:59 GMT" "Sunset v1"
assert_header "liste" 'Link: </api/v2>; rel="successor-version"' "Link v1"
assert_header "liste" "X-API-Version: 2" "X-API-Version v1"
jq -e 'type == "array" and length == 2 and .[0].id == 1 and .[1].id == 2' "${STAGE_PREFIX}_liste.json" >/dev/null

# Version inexistante : 404 JSON.
request "version_inexistante" "GET" "/api/v9/commandes" "" "404" "$ROOT_URL"
jq -e '.erreur == "Route introuvable"' "${STAGE_PREFIX}_version_inexistante.json" >/dev/null

# 2. Consultation d'une commande existante.
request "une" "GET" "/commandes/1" "" "200"
jq -e '.id == 1 and .client_id == 1 and .statut == "en_attente"' "${STAGE_PREFIX}_une.json" >/dev/null

# 3. Consultation d'une commande inexistante.
request "404" "GET" "/commandes/999999" "" "404"
jq -e '.erreur == "Commande introuvable"' "${STAGE_PREFIX}_404.json" >/dev/null

# 4. Création d'une commande contrôlée.
request "creation" "POST" "/commandes" \
    '{"client_id":1,"date_commande":"2026-02-01","statut":"en_attente"}' "201"
CREATED_ID="$(jq -r '.id' "${STAGE_PREFIX}_creation.json")"
if [ -z "$CREATED_ID" ] || [ "$CREATED_ID" = "null" ]; then
    echo "ÉCHEC creation: identifiant créé absent" >&2
    exit 1
fi
if ! printf '%s\n' "$LAST_HEADERS" | grep -qi "^Location: /api/v1/commandes/${CREATED_ID}"; then
    echo "ÉCHEC creation: en-tête Location incorrect" >&2
    exit 1
fi

# 5. Validation avec données invalides.
request "validation" "POST" "/commandes" \
    '{"client_id":"","statut":"faux"}' "400"
jq -e '.erreur == "client_id : obligatoire"' "${STAGE_PREFIX}_validation.json" >/dev/null

# 6. Suppression de la commande créée.
request "suppression" "DELETE" "/commandes/${CREATED_ID}" "" "204"
if [ -s "${STAGE_PREFIX}_suppression.json" ]; then
    echo "ÉCHEC suppression: le corps 204 doit être vide" >&2
    exit 1
fi

# Vérification complémentaire : la commande supprimée est bien absente.
request "suppression_verification" "GET" "/commandes/${CREATED_ID}" "" "404"
jq -e '.erreur == "Commande introuvable"' "${STAGE_PREFIX}_suppression_verification.json" >/dev/null

NAMES=(
    "liste"
    "une"
    "404"
    "creation"
    "validation"
    "suppression"
    "suppression_verification"
)

# Contrat strict des champs et types v1 : échoue si un champ change.
V1_KEYS='["client_email","client_id","client_nom","date_commande","date_limite_paiement","date_paiement","id","paiement_id","statut"]'
jq -e --argjson keys "$V1_KEYS" '
    type == "array" and length == 2
    and all(.[];
        (keys == $keys)
        and (.id | type) == "number" and .id == (.id | floor)
        and (.client_id | type) == "number"
        and (.date_commande | type) == "string"
        and (.date_limite_paiement == null or (.date_limite_paiement | type) == "string")
        and (.statut | type) == "string"
        and (.client_nom | type) == "string"
        and (.client_email == null or (.client_email | type) == "string")
        and (.paiement_id == null or (.paiement_id | type) == "number")
        and (.date_paiement == null or (.date_paiement | type) == "string")
    )
' "${STAGE_PREFIX}_liste.json" >/dev/null || {
    echo "ÉCHEC contrat v1: champs ou types modifiés dans la liste" >&2
    exit 1
}
jq -e --argjson keys "$V1_KEYS" '
    (keys == $keys)
    and .id == 1 and (.id | type) == "number"
    and .client_id == 1 and (.client_id | type) == "number"
    and .statut == "en_attente" and (.date_commande | type) == "string"
' "${STAGE_PREFIX}_une.json" >/dev/null || {
    echo "ÉCHEC contrat v1: champs ou types modifiés dans un élément" >&2
    exit 1
}
jq -e 'keys == ["id"] and (.id | type) == "number" and .id == (.id | floor)' \
    "${STAGE_PREFIX}_creation.json" >/dev/null || {
    echo "ÉCHEC contrat v1: réponse de création modifiée" >&2
    exit 1
}
jq -e 'keys == ["erreur"] and (.erreur | type) == "string"' \
    "${STAGE_PREFIX}_404.json" "${STAGE_PREFIX}_validation.json" \
    "${STAGE_PREFIX}_suppression_verification.json" >/dev/null || {
    echo "ÉCHEC contrat v1: format d'erreur modifié" >&2
    exit 1
}
echo "Contrat de champs et types v1 vérifié."

if [ -f "${OUTPUT_PREFIX}_liste.json" ]; then
    for name in "${NAMES[@]}"; do
        if ! diff -u "${OUTPUT_PREFIX}_${name}.json" "${STAGE_PREFIX}_${name}.json"; then
            echo "RÉGRESSION v1 détectée dans ${name}." >&2
            echo "La référence ${OUTPUT_PREFIX}_${name}.json est conservée." >&2
            exit 1
        fi
    done
    echo "Comparaison avec les références ${OUTPUT_PREFIX}_*.json : identique."
fi

for name in "${NAMES[@]}"; do
    mv "${STAGE_PREFIX}_${name}.json" "${OUTPUT_PREFIX}_${name}.json"
done

echo "Tests de compatibilité v1 réussis. Réponses : ${OUTPUT_PREFIX}_*.json"
