#!/usr/bin/env bash
# Bukti: jumlah peminjaman SEBELUM dihapus. Jalankan: sudo bash scripts/bukti/db-sebelum.sh
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
DB="${1:-$ROOT/database/database.sqlite}"
whoami; date
echo -n "peminjaman sebelum dihapus: "
sqlite3 "$DB" "SELECT COUNT(*) FROM peminjaman;"
