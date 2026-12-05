#!/usr/bin/env bash
# Bukti akhir: lihat database dalam bentuk tersimpan (password ter-hash, telepon terenkripsi).
# Jalankan: sudo bash scripts/bukti/db-lihat.sh
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
DB="${1:-$ROOT/database/database.sqlite}"
whoami; date
sqlite3 -header -column "$DB" \
  "SELECT id, email, role, substr(password,1,29) AS password_hash, substr(no_telepon,1,31) AS no_telepon_enc FROM anggota;"
