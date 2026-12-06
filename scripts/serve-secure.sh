#!/usr/bin/env bash
# Menyalakan aplikasi dalam MODE SECURE di localhost:8000.
#
# Pemakaian:
#   bash scripts/serve-secure.sh
#
# ENABLE_VULN_ROUTES=false dipaksa hanya untuk proses ini, sehingga /vuln/*
# selalu 404. Cocok untuk demo "after" dan untuk memastikan server VM/secure
# tidak pernah mengekspos versi rentan.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

HOST="127.0.0.1"
PORT="8000"
BASE="http://${HOST}:${PORT}"

die() { echo "DITOLAK: $*" >&2; exit 1; }

for arg in "$@"; do
    [[ -z "$arg" ]] && continue
    [[ "$arg" == *"0.0.0.0"* ]] && die "host 0.0.0.0 tidak diizinkan."
    [[ "$arg" == *"--host"* ]] && die "argumen --host tidak diizinkan; host dikunci ke ${HOST}."
done

if curl -s -o /dev/null --max-time 1 "$BASE/" 2>/dev/null; then
    die "port ${PORT} sudah dipakai. Hentikan server lain dulu."
fi

command -v php >/dev/null || die "php tidak ditemukan di PATH."

cat <<EOF
===============================================================
 MODE SECURE — kontrol keamanan aktif.
 Alamat : ${BASE}
 Batas  : ${HOST} (loopback), port ${PORT}
 /vuln/*: 404 (ENABLE_VULN_ROUTES=false untuk proses ini)
 Hentikan: Ctrl+C
===============================================================
EOF

php artisan config:clear >/dev/null

ENABLE_VULN_ROUTES=false php artisan serve --host="$HOST" --port="$PORT" &
SERVER_PID=$!

cleanup() {
    echo
    echo "Menghentikan server (pid ${SERVER_PID})..."
    kill "$SERVER_PID" 2>/dev/null || true
    wait "$SERVER_PID" 2>/dev/null || true
}
trap cleanup INT TERM EXIT

echo "Menunggu server siap..."
READY=0
for _ in $(seq 1 40); do
    if ! kill -0 "$SERVER_PID" 2>/dev/null; then
        die "server berhenti sebelum siap (cek log di atas)."
    fi

    if [[ "$(curl -s -o /dev/null -w '%{http_code}' --max-time 1 "${BASE}/secure/login" 2>/dev/null)" == "200" ]]; then
        READY=1
        break
    fi
    sleep 0.5
done

[[ "$READY" -eq 1 ]] || die "server tidak merespons /secure/login dalam 20 detik."

VULN_TEST="$(curl -s -o /dev/null -w '%{http_code}' "${BASE}/vuln/test")"
SECURE_LOGIN="$(curl -s -o /dev/null -w '%{http_code}' "${BASE}/secure/login")"

cat <<EOF

Verifikasi:
  GET /vuln/test     -> ${VULN_TEST}   (harus 404)
  GET /secure/login  -> ${SECURE_LOGIN}   (harus 200)

Jika status /vuln/test BUKAN 404, route vulnerable masih aktif — periksa .env/config cache.

Buka: ${BASE}/secure/login
Akun uji: admin@perpus.test / fadil12345678

Tekan Ctrl+C untuk berhenti.
EOF

wait "$SERVER_PID"
