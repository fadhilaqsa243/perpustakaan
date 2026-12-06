#!/usr/bin/env bash
# Menyalakan aplikasi dalam MODE VULNERABLE hanya di localhost:8001.
#
# Kenapa skrip ini ada:
#   Versi /vuln sengaja memiliki celah (SQLi, XSS, IDOR). Skrip ini memastikan
#   server hanya mendengarkan 127.0.0.1 dan menyalakan route /vuln lewat
#   environment proses, TANPA mengubah .env secara permanen.
#
# Pemakaian:
#   bash scripts/serve-vuln.sh
#
# Hentikan dengan Ctrl+C. Skrip tidak menerima argumen host/port.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

HOST="127.0.0.1"
PORT="8001"
BASE="http://${HOST}:${PORT}"

die() { echo "DITOLAK: $*" >&2; exit 1; }

# ---------------------------------------------------------------- fail-closed
# Tolak setiap upaya mengarahkan server ke jaringan.
for arg in "$@"; do
    [[ -z "$arg" ]] && continue

    if [[ "$arg" == *"0.0.0.0"* ]]; then
        die "host 0.0.0.0 tidak diizinkan. Mode vulnerable hanya untuk loopback."
    fi

    if [[ "$arg" == *"--host"* ]]; then
        die "argumen --host tidak diizinkan; host dikunci ke ${HOST}."
    fi

    if [[ "$arg" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]] && [[ "$arg" != "$HOST" ]]; then
        die "IP ${arg} bukan loopback. Mode vulnerable hanya untuk localhost."
    fi
done

if curl -s -o /dev/null --max-time 1 "$BASE/" 2>/dev/null; then
    die "port ${PORT} sudah dipakai. Hentikan server lain dulu (netstat -ano | grep ${PORT})."
fi

command -v php >/dev/null || die "php tidak ditemukan di PATH."

cat <<EOF
===============================================================
 MODE VULNERABLE — HANYA UNTUK LOCALHOST.
 JANGAN diekspos ke jaringan/internet.
 SQLi, XSS, IDOR, dan password plaintext aktif di /vuln/*.
===============================================================
 Alamat : ${BASE}
 Batas  : ${HOST} (loopback), port ${PORT}
 .env   : tidak diubah (ENABLE_VULN_ROUTES hanya untuk proses ini)
 Hentikan: Ctrl+C
===============================================================
EOF

# Pastikan config cache tidak menyimpan nilai ENABLE_VULN_ROUTES lama.
php artisan config:clear >/dev/null

# ENABLE_VULN_ROUTES hanya berlaku untuk proses server ini (dotenv immutable:
# environment proses menang atas isi .env).
ENABLE_VULN_ROUTES=true php artisan serve --host="$HOST" --port="$PORT" &
SERVER_PID=$!

cleanup() {
    echo
    echo "Menghentikan server (pid ${SERVER_PID})..."
    kill "$SERVER_PID" 2>/dev/null || true
    wait "$SERVER_PID" 2>/dev/null || true
}
trap cleanup INT TERM EXIT

# ---------------------------------------------------------------- verifikasi
echo "Menunggu server siap..."
READY=0
for _ in $(seq 1 40); do
    if ! kill -0 "$SERVER_PID" 2>/dev/null; then
        die "server berhenti sebelum siap (cek log di atas)."
    fi

    if [[ "$(curl -s -o /dev/null -w '%{http_code}' --max-time 1 "${BASE}/vuln/test" 2>/dev/null)" == "200" ]]; then
        READY=1
        break
    fi
    sleep 0.5
done

[[ "$READY" -eq 1 ]] || die "server tidak merespons /vuln/test dalam 20 detik."

VULN_TEST="$(curl -s -o /dev/null -w '%{http_code}' "${BASE}/vuln/test")"
SECURE_LOGIN="$(curl -s -o /dev/null -w '%{http_code}' "${BASE}/secure/login")"
LISTEN="$(netstat -ano 2>/dev/null | grep -E "[:.]${PORT}[[:space:]]" | grep -i listen | head -1 || true)"

cat <<EOF

Verifikasi:
  GET /vuln/test     -> ${VULN_TEST}   (harus 200)
  GET /secure/login  -> ${SECURE_LOGIN}   (harus 200)
  Listen             -> ${LISTEN:-tidak terbaca (netstat tidak tersedia)}

${VULN_TEST} != 200 atau ${SECURE_LOGIN} != 200 berarti setup gagal.
Buka: ${BASE}/vuln/login
Akun uji: fadil@perpus.test / fadil12345678  (atau admin@perpus.test / fadil12345678)

Tekan Ctrl+C untuk berhenti.
EOF

wait "$SERVER_PID"
