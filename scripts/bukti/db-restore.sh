#!/usr/bin/env bash
# Bukti: restore dari arsip terenkripsi lalu tampilkan jumlahnya.
# Jalankan: sudo bash scripts/bukti/db-restore.sh
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
whoami; date
APP_DIR="$ROOT" "$ROOT/deploy/scripts/restore.sh" --yes
echo -n "peminjaman sesudah restore: "
sqlite3 "$ROOT/database/database.sqlite" "SELECT COUNT(*) FROM peminjaman;"
