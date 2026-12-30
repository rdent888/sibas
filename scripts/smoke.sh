#!/usr/bin/env bash
#
# Smoke test end-to-end SIBAS: login web + API, setoran multi-baris,
# penarikan valid/ditolak, rekap, pembagian peran, CSRF, dan pembersihan.
#
# Usage: bash scripts/smoke.sh [port]
set -uo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PHP="${PHP:-$HOME/.local/php84/bin/php}"
PORT="${1:-8099}"
BASE="http://127.0.0.1:$PORT"
BODY="$(mktemp)"
JAR_ADMIN="$(mktemp)"
JAR_PET="$(mktemp)"
SERVER_LOG="$(mktemp)"
PASS=0
FAIL=0

cleanup_server() {
    if [ -n "${SERVER_PID:-}" ]; then
        kill "$SERVER_PID" 2>/dev/null || true
        wait "$SERVER_PID" 2>/dev/null || true
    fi
    rm -f "$BODY" "$JAR_ADMIN" "$JAR_PET" "$SERVER_LOG"
}
trap cleanup_server EXIT

ok()  { echo "  PASS: $*"; PASS=$((PASS + 1)); }
bad() { echo "  FAIL: $*"; FAIL=$((FAIL + 1)); }

assert_eq() { # label expected actual
    if [ "$2" = "$3" ]; then
        ok "$1 (=$3)"
    else
        bad "$1 — expected '$2', got '$3'"
    fi
}

assert_contains() { # label file needle
    if grep -q "$3" "$2" 2>/dev/null; then
        ok "$1"
    else
        bad "$1 — '$3' tidak ada di respons"
    fi
}

api() { # method path token [json-body]
    local method="$1" path="$2" token="$3" data="${4:-}"
    if [ -n "$data" ]; then
        curl -s -o "$BODY" -w '%{http_code}' -X "$method" "$BASE$path" \
            -H "Authorization: Bearer ${token}" \
            -H 'Content-Type: application/json' \
            -d "$data"
    else
        curl -s -o "$BODY" -w '%{http_code}' -X "$method" "$BASE$path" \
            -H "Authorization: Bearer ${token}"
    fi
}

jget() { "$PHP" "$ROOT/scripts/json_value.php" "$1" < "$BODY"; }

api_login() { # username password
    curl -s -X POST "$BASE/api/login" \
        -H 'Content-Type: application/json' \
        --data "{\"username\":\"$1\",\"password\":\"$2\"}" > "$BODY"
    "$PHP" "$ROOT/scripts/json_value.php" token < "$BODY"
}

web_login() { # username password jar -> http code
    local user="$1" pass="$2" jar="$3" page token
    page="$(mktemp)"
    curl -s -c "$jar" "$BASE/login" -o "$page"
    token="$(grep -o 'name="csrf_test_name" value="[^"]*"' "$page" | head -1 | sed 's/.*value="//; s/"$//')"
    rm -f "$page"

    if [ -z "$token" ]; then
        echo "0"
        return
    fi

    curl -s -b "$jar" -c "$jar" -o /dev/null -w '%{http_code}' -X POST \
        --data-urlencode "csrf_test_name=$token" \
        --data-urlencode "username=$user" \
        --data-urlencode "password=$pass" \
        "$BASE/login"
}

# ---------------------------------------------------------------- setup
"$PHP" "$ROOT/scripts/smoke_cleanup.php" >/dev/null 2>&1

"$PHP" -S 127.0.0.1:$PORT -t "$ROOT/public" "$ROOT/scripts/router.php" > "$SERVER_LOG" 2>&1 &
SERVER_PID=$!

for _ in $(seq 1 50); do
    curl -sf -o /dev/null "$BASE/login" && break
    sleep 0.2
done

echo "== SIBAS smoke test pada $BASE =="

echo "[1] Halaman web & autentikasi"
code="$(curl -s -o /dev/null -w '%{http_code}' "$BASE/login")"
assert_eq "GET /login" 200 "$code"

code="$(web_login admin admin12345 "$JAR_ADMIN")"
assert_eq "POST /login admin" 303 "$code"

code="$(curl -s -b "$JAR_ADMIN" -o "$BODY" -w '%{http_code}' "$BASE/dashboard")"
assert_eq "GET /dashboard (admin)" 200 "$code"
assert_contains "dashboard menampilkan ringkasan" "$BODY" "Dashboard"

echo "[2] API: login, nasabah, peran"
TOKEN="$(api_login admin admin12345)"
if [ -n "$TOKEN" ]; then ok "API /api/login admin menghasilkan token"; else bad "API /api/login admin gagal"; fi

code="$(api GET /api/nasabah "$TOKEN")"
assert_eq "GET /api/nasabah" 200 "$code"
assert_eq "jumlah nasabah API (120)" 120 "$(jget count)"

code="$(api GET /api/nasabah "")"
assert_eq "GET /api/nasabah tanpa token" 401 "$code"

code="$(api POST /api/nasabah "$TOKEN" '{"kode_nasabah":"SMOKE-001","nama":"Nasabah Uji Smoke","no_hp":"081234567890"}')"
assert_eq "POST /api/nasabah" 201 "$code"
SMOKE_ID="$(jget data.id)"

code="$(api POST /api/nasabah "$TOKEN" '{"kode_nasabah":"SMOKE-001","nama":"Duplikat"}')"
assert_eq "POST /api/nasabah duplikat (409)" 409 "$code"

code="$(api GET /api/jenis-sampah "$TOKEN")"
assert_eq "GET /api/jenis-sampah" 200 "$code"
J1="$(jget 'data.0.id')";  P1="$(jget 'data.0.harga_per_kg')"
J2="$(jget 'data.1.id')";  P2="$(jget 'data.1.harga_per_kg')"
J3="$(jget 'data.2.id')";  P3="$(jget 'data.2.harga_per_kg')"
J4="$(jget 'data.3.id')";  P4="$(jget 'data.3.harga_per_kg')"
if [ -n "$J1" ] && [ -n "$J4" ]; then ok "data jenis sampah diambil API"; else bad "data jenis sampah tidak lengkap"; fi

echo "[3] Setoran web multi-baris + rekap"
page="$(mktemp)"
curl -s -b "$JAR_ADMIN" "$BASE/setoran/tambah" -o "$page"
CSRF="$(grep -o 'name="csrf_test_name" value="[^"]*"' "$page" | head -1 | sed 's/.*value="//; s/"$//')"
rm -f "$page"

TODAY="$(date +%F)"
EXPECT_WEB="$(php -r "echo (int) round(2 * $P1 + 3.5 * $P2);")"

code="$(curl -s -b "$JAR_ADMIN" -o /dev/null -w '%{http_code}' -X POST \
    --data-urlencode "csrf_test_name=$CSRF" \
    --data-urlencode "nasabah_id=$SMOKE_ID" \
    --data-urlencode "tanggal=$TODAY" \
    --data-urlencode "baris[jenis_sampah_id][0]=$J1" \
    --data-urlencode "baris[berat_kg][0]=2" \
    --data-urlencode "baris[jenis_sampah_id][1]=$J2" \
    --data-urlencode "baris[berat_kg][1]=3.5" \
    "$BASE/setoran")"
assert_eq "POST /setoran web (2 baris, 303)" 303 "$code"

code="$(api GET "/api/rekap?bulan=$(date +%Y-%m)&nasabah_id=$SMOKE_ID" "$TOKEN")"
assert_eq "GET /api/rekap (web setoran)" 200 "$code"
assert_eq "total setoran nasabah smoke (web)" "$EXPECT_WEB" "$(jget data.periode.total_setoran)"
assert_eq "jumlah setoran nasabah smoke" 1 "$(jget 'data.periode.jumlah_setoran')"

echo "[4] API setoran multi-baris + penarikan"
EXPECT_API="$(php -r "echo (int) round(1 * $P1 + 2 * $P3 + 0.5 * $P4);")"
code="$(api POST /api/setoran "$TOKEN" "{\"nasabah_id\":$SMOKE_ID,\"tanggal\":\"$TODAY\",\"baris\":[{\"jenis_sampah_id\":$J1,\"berat_kg\":1},{\"jenis_sampah_id\":$J3,\"berat_kg\":2},{\"jenis_sampah_id\":$J4,\"berat_kg\":0.5}]}")"
assert_eq "POST /api/setoran (3 baris, 201)" 201 "$code"
assert_eq "total nilai setoran API" "$EXPECT_API" "$(jget 'data.setoran.total_nilai')"
assert_eq "detail setoran API tersimpan lengkap" 3 "$(jget data.detail)"

SALDO=$((EXPECT_WEB + EXPECT_API))

code="$(api POST /api/penarikan "$TOKEN" "{\"nasabah_id\":$SMOKE_ID,\"tanggal\":\"$TODAY\",\"jumlah\":$((SALDO + 1))}")"
assert_eq "penarikan melebihi saldo ditolak (422)" 422 "$code"

code="$(api POST /api/penarikan "$TOKEN" "{\"nasabah_id\":$SMOKE_ID,\"tanggal\":\"$TODAY\",\"jumlah\":$SALDO}")"
assert_eq "penarikan sesuai saldo (201)" 201 "$code"

code="$(api POST /api/penarikan "$TOKEN" "{\"nasabah_id\":$SMOKE_ID,\"tanggal\":\"$TODAY\",\"jumlah\":1}")"
assert_eq "penarikan setelah saldo 0 ditolak (422)" 422 "$code"

code="$(api GET "/api/rekap?bulan=$(date +%Y-%m)&nasabah_id=$SMOKE_ID" "$TOKEN")"
assert_eq "rekap total_setoran" "$((EXPECT_WEB + EXPECT_API))" "$(jget data.periode.total_setoran)"
assert_eq "rekap total_penarikan" "$SALDO" "$(jget data.periode.total_penarikan)"
assert_eq "rekap selisih setelah tarik penuh" 0 "$(jget data.periode.selisih)"

echo "[5] Pembagian peran & CSRF"
JAR_PET2="$(mktemp)"
code="$(web_login petugas petugas12345 "$JAR_PET2")"
assert_eq "POST /login petugas" 303 "$code"

code="$(curl -s -b "$JAR_PET2" -o /dev/null -w '%{http_code}' "$BASE/pengguna")"
assert_eq "petugas ditolak halaman /pengguna (302)" 302 "$code"
code="$(curl -s -b "$JAR_PET2" -o /dev/null -w '%{http_code}' "$BASE/jenis-sampah")"
assert_eq "petugas ditolak halaman /jenis-sampah (302)" 302 "$code"
code="$(curl -s -b "$JAR_PET2" -o /dev/null -w '%{http_code}' "$BASE/setoran/tambah")"
assert_eq "petugas boleh input setoran (200)" 200 "$code"

# Tanpa token CSRF (dan tanpa cookie CSRF) -> harus ditolak
grep -v 'csrf_cookie_name' "$JAR_ADMIN" > "$JAR_ADMIN.tmp" 2>/dev/null || true
mv "$JAR_ADMIN.tmp" "$JAR_ADMIN"

code="$(curl -s -b "$JAR_ADMIN" -o /dev/null -w '%{http_code}' -X POST \
    --data-urlencode "nasabah_id=$SMOKE_ID" \
    --data-urlencode "tanggal=$TODAY" \
    --data-urlencode "baris[jenis_sampah_id][0]=$J1" \
    --data-urlencode "baris[berat_kg][0]=1" \
    "$BASE/setoran")"
if [ "$code" = "403" ] || [ "$code" = "303" ]; then
    ok "POST /setoran tanpa CSRF ditolak ($code)"
else
    bad "POST /setoran tanpa CSRF harus ditolak, dapat $code"
fi

# Token CSRF salah -> 403
page="$(mktemp)"
curl -s -b "$JAR_ADMIN" "$BASE/setoran/tambah" -o "$page"
CSRF_BAD="$(grep -o 'name="csrf_test_name" value="[^"]*"' "$page" | head -1 | sed 's/.*value="//; s/"$//')"
rm -f "$page"
if [ -n "$CSRF_BAD" ]; then
    CSRF_BAD="x${CSRF_BAD}x"
    code="$(curl -s -b "$JAR_ADMIN" -o /dev/null -w '%{http_code}' -X POST \
        --data-urlencode "csrf_test_name=$CSRF_BAD" \
        --data-urlencode "nasabah_id=$SMOKE_ID" \
        --data-urlencode "tanggal=$TODAY" \
        --data-urlencode "baris[jenis_sampah_id][0]=$J1" \
        --data-urlencode "baris[berat_kg][0]=1" \
        "$BASE/setoran")"
    if [ "$code" = "403" ] || [ "$code" = "303" ]; then
        ok "POST /setoran CSRF salah ditolak ($code)"
    else
        bad "POST /setoran CSRF salah harus ditolak, dapat $code"
    fi
fi

echo "[6] Halaman render"
for path in nasabah jenis-sampah setoran penarikan rekap pengguna; do
    code="$(curl -s -b "$JAR_ADMIN" -o /dev/null -w '%{http_code}' "$BASE/$path")"
    assert_eq "admin GET /$path" 200 "$code"
done

code="$(curl -s -b "$JAR_PET2" -o /dev/null -w '%{http_code}' "$BASE/dashboard")"
assert_eq "petugas GET /dashboard" 200 "$code"
for path in setoran penarikan rekap; do
    code="$(curl -s -b "$JAR_PET2" -o /dev/null -w '%{http_code}' "$BASE/$path")"
    assert_eq "petugas GET /$path" 200 "$code"
done
code="$(curl -s -b "$JAR_PET2" -o /dev/null -w '%{http_code}' "$BASE/pengguna")"
assert_eq "petugas GET /pengguna ditolak (302)" 302 "$code"

rm -f "$JAR_PET2"

echo "[7] Pembersihan data uji"
"$PHP" "$ROOT/scripts/smoke_cleanup.php" >/dev/null
code="$(api GET "/api/nasabah?q=SMOKE-001" "$TOKEN")"
assert_eq "data SMOKE terhapus (count 0)" 0 "$(jget count)"

echo
echo "Hasil: $PASS lulus, $FAIL gagal"
if [ "$FAIL" -ne 0 ]; then
    echo "--- log server ---"
    tail -40 "$SERVER_LOG"
    exit 1
fi

echo "SMOKE LULUS"