#!/usr/bin/env bash
# Membuktikan optimistic locking pada MySQL sungguhan:
# 20 request PATCH status paralel dengan version yang sama harus menghasilkan
# tepat 1x 200, 19x 409, version naik 1, dan 1 baris audit status_changed.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
EMAIL="${EMAIL:-petugas@example.com}"
REPORTER_EMAIL="${REPORTER_EMAIL:-user@example.com}"

env_value() {
  grep -E "^$1=" .env 2>/dev/null | tail -n 1 | cut -d= -f2- | tr -d '\r' | sed 's/^"//; s/"$//'
}

PASSWORD="${PASSWORD:-$(env_value SEED_PASSWORD)}"
PASSWORD="${PASSWORD:-password}"

DB_HOST="${DB_HOST:-$(env_value DB_HOST)}"
DB_PORT="${DB_PORT:-$(env_value DB_PORT)}"
DB_DATABASE="${DB_DATABASE:-$(env_value DB_DATABASE)}"
DB_USERNAME="${DB_USERNAME:-$(env_value DB_USERNAME)}"
DB_PASSWORD="${DB_PASSWORD:-$(env_value DB_PASSWORD)}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_USERNAME="${DB_USERNAME:-root}"

MYSQL_BIN="${MYSQL_BIN:-mysql}"
if ! command -v "$MYSQL_BIN" >/dev/null 2>&1; then
  if [ -x /c/xampp/mysql/bin/mysql.exe ]; then
    MYSQL_BIN=/c/xampp/mysql/bin/mysql.exe
  fi
fi

MYSQL_ARGS=(--host="$DB_HOST" --port="$DB_PORT" --user="$DB_USERNAME" --database="$DB_DATABASE" --batch --skip-column-names)
if [ -n "$DB_PASSWORD" ]; then
  MYSQL_ARGS+=("--password=$DB_PASSWORD")
fi

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

echo "== Login API sebagai $EMAIL =="
LOGIN_RESPONSE="$(curl -sS -X POST "$BASE_URL/api/login" \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d "{\"email\":\"$EMAIL\",\"password\":\"$PASSWORD\"}")"

read -r TOKEN STAFF_UNIT_ID < <(printf '%s' "$LOGIN_RESPONSE" | php -r '
  $j = json_decode(stream_get_contents(STDIN), true);
  echo ($j["token"] ?? "") . " " . ($j["user"]["service_unit_id"] ?? "") . "\n";
')
if [ -z "${TOKEN:-}" ] || [ -z "${STAFF_UNIT_ID:-}" ]; then
  echo "Gagal login: $LOGIN_RESPONSE"
  exit 2
fi
echo "Token Sanctum petugas diperoleh (unit petugas=$STAFF_UNIT_ID)."

echo
echo "== Login pelapor ($REPORTER_EMAIL) untuk membuat tiket =="
REPORTER_LOGIN="$(curl -sS -X POST "$BASE_URL/api/login" \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d "{\"email\":\"$REPORTER_EMAIL\",\"password\":\"$PASSWORD\"}")"
REPORTER_TOKEN="$(printf '%s' "$REPORTER_LOGIN" | php -r '
  $j = json_decode(stream_get_contents(STDIN), true);
  echo ($j["token"] ?? "") . "\n";
')"
if [ -z "${REPORTER_TOKEN:-}" ]; then
  echo "Gagal login pelapor: $REPORTER_LOGIN"
  exit 2
fi

echo
echo "== Siapkan tiket open (via POST /api/tickets sebagai pelapor) =="
# Tiket baru dimulai dengan audit 'created', sehingga baris status_changed
# dihitung murni dari percobaan race ini (dan skrip bisa dijalankan ulang).
CREATE_RESPONSE="$(curl -sS -X POST "$BASE_URL/api/tickets" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $REPORTER_TOKEN" \
  -H 'Content-Type: application/json' \
  -d "{\"type\":\"complaint\",\"service_unit_id\":$STAFF_UNIT_ID,\"title\":\"Audit race status paralel\",\"description\":\"Tiket uji konkurensi optimistic locking pada MySQL sungguhan.\",\"priority\":\"medium\",\"is_anonymous\":false}")"

read -r TICKET_ID INITIAL_STATUS INITIAL_VERSION < <(printf '%s' "$CREATE_RESPONSE" | php -r '
  $j = json_decode(stream_get_contents(STDIN), true);
  $t = $j["data"] ?? [];
  echo ($t["id"] ?? "") . " " . ($t["status"] ?? "") . " " . ($t["version"] ?? "") . "\n";
')
if [ -z "${TICKET_ID:-}" ] || [ "$INITIAL_STATUS" != "open" ]; then
  echo "Gagal membuat/menemukan tiket open: $CREATE_RESPONSE"
  exit 2
fi
echo "Tiket #$TICKET_ID, status awal=$INITIAL_STATUS, version awal=$INITIAL_VERSION"

echo
echo "== Kirim 20 request PATCH status=in_progress paralel (version=$INITIAL_VERSION) =="
export TMP BASE_URL TICKET_ID TOKEN INITIAL_VERSION

seq 1 20 | xargs -P 20 -I {} bash -c '
  code=$(curl -sS -o /dev/null -w "%{http_code}" -X PATCH "$BASE_URL/api/tickets/$TICKET_ID/status" \
    -H "Accept: application/json" \
    -H "Authorization: Bearer $TOKEN" \
    -H "Content-Type: application/json" \
    -d "{\"status\":\"in_progress\",\"version\":$INITIAL_VERSION}")
  echo "$code" > "$TMP/code_{}"
'

COUNT_200="$(awk '$1 == "200" { n++ } END { print n + 0 }' "$TMP"/code_*)"
COUNT_409="$(awk '$1 == "409" { n++ } END { print n + 0 }' "$TMP"/code_*)"
COUNT_OTHER="$(awk '$1 != "200" && $1 != "409" { n++ } END { print n + 0 }' "$TMP"/code_*)"

echo "Jumlah 200 : $COUNT_200"
echo "Jumlah 409 : $COUNT_409"
echo "Jumlah lainnya: $COUNT_OTHER"

echo
echo "== Kondisi akhir di MySQL =="
DB_ROW="$("$MYSQL_BIN" "${MYSQL_ARGS[@]}" --execute="SELECT status, version FROM tickets WHERE id = $TICKET_ID;" | tr -d '\r')"
FINAL_STATUS="$(printf '%s\n' "$DB_ROW" | awk 'NR == 1 { print $1 }')"
FINAL_VERSION="$(printf '%s\n' "$DB_ROW" | awk 'NR == 1 { print $2 }')"
AUDIT_COUNT="$("$MYSQL_BIN" "${MYSQL_ARGS[@]}" --execute="SELECT COUNT(*) FROM ticket_histories WHERE ticket_id = $TICKET_ID AND action = 'status_changed';" | tr -d '\r')"

echo "status akhir        : $FINAL_STATUS"
echo "version akhir       : $FINAL_VERSION (naik dari $INITIAL_VERSION)"
echo "audit status_changed: $AUDIT_COUNT"

echo
if [ "$COUNT_200" -eq 1 ] \
  && [ "$COUNT_409" -eq 19 ] \
  && [ "$FINAL_VERSION" -eq $((INITIAL_VERSION + 1)) ] \
  && [ "$AUDIT_COUNT" -eq 1 ]; then
  echo "PASS"
  exit 0
else
  echo "FAIL"
  exit 1
fi
