#!/usr/bin/env bash
# Bukti: hapus 1 baris lalu tampilkan jumlahnya. Jalankan: sudo bash scripts/bukti/db-hapus.sh
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
DB="${1:-$ROOT/database/database.sqlite}"
whoami; date

# Di VM, database milik appsvc. Hapus sebagai appsvc agar ownership tidak berubah.
SQLITE=(sqlite3)
if id appsvc >/dev/null 2>&1; then
  SQLITE=(sudo -u appsvc sqlite3)
fi

"${SQLITE[@]}" "$DB" "DELETE FROM peminjaman WHERE id=2;"
echo -n "peminjaman sesudah dihapus: "
"${SQLITE[@]}" "$DB" "SELECT COUNT(*) FROM peminjaman;"
