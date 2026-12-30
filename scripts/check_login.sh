#!/usr/bin/env bash
# Uji cepat login & hak akses (dipakai smoke.sh juga).
set -uo pipefail

BASE="${BASE:-http://127.0.0.1:8080}"
JAR="$(mktemp)"
FAIL=0

token_of() {
    # ambil nilai csrf_test_name dari halaman
    grep -o 'name="csrf_test_name" value="[^"]*"' "$1" | head -1 | sed 's/.*value="//; s/"$//'
}

login() {
    local user="$1" pass="$2" jar="$3"
    local page token
    page="$(mktemp)"
    curl -s -c "$jar" "$BASE/login" -o "$page"
    token="$(token_of "$page")"
    rm -f "$page"
    if [ -z "$token" ]; then echo "TOKEN KOSONG"; return 1; fi
    curl -s -b "$jar" -c "$jar" -o /dev/null -w '%{http_code}' \
        -X POST -d "csrf_test_name=$token&username=$user&password=$pass" "$BASE/login"
}

code=$(login admin admin12345 "$JAR")
echo "POST /login admin -> $code (expect 302)"
echo -n "GET /dashboard as admin -> "
curl -s -b "$JAR" -o /tmp/dash.html -w '%{http_code}\n' http://127.0.0.1:8080/dashboard
grep -q "Dashboard" /tmp/dash.html && echo "  dashboard content: OK" || { echo "  dashboard content: FAIL"; FAIL=1; }

echo -n "GET /pengguna as petugas (harus 302 ke dashboard) -> "
# login petugas di jar terpisah
JAR2="$(mktemp)"
code2=$(login petugas petugas12345 "$JAR2")
echo "$code2"
curl -s -b "$JAR2" -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8080/pengguna

echo -n "GET /jenis-sampah as petugas (harus 302) -> "
curl -s -b "$JAR2" -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8080/jenis-sampah

echo -n "GET /setoran/tambah as petugas (harus 200) -> "
curl -s -b "$JAR2" -o /tmp/form.html -w '%{http_code}\n' http://127.0.0.1:8080/setoran/tambah
grep -q 'data-setoran-form' /tmp/form.html && echo "  form multi-baris: OK" || { echo "  form: FAIL"; FAIL=1; }

rm -f "$JAR" "$JAR2" /tmp/dash.html /tmp/form.html
exit $FAIL