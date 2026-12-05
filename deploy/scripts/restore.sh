#!/usr/bin/env bash
# Restore backup terenkripsi + verifikasi hash — Syarat 7.
#
# Pemakaian:
#   sudo deploy/scripts/restore.sh /backup/perpustakaan_20261205_020000.tar.gz.enc
#   sudo deploy/scripts/restore.sh --yes /backup/perpustakaan_20261205_020000.tar.gz.enc
#   sudo deploy/scripts/restore.sh            # memakai arsip terbaru di /backup
#
# Yang dilakukan:
#   1. Cocokkan SHA-256 arsip dengan /backup/daftar_hash.txt
#   2. Dekripsi AES-256-CBC + PBKDF2, ekstrak ke direktori sementara
#   3. integrity_check SQLite
#   4. Simpan database lama sebagai database.sqlite.bak-<waktu>
#   5. Pasang database hasil restore dengan ownership appsvc:www-data
#   6. Tampilkan durasi total (bahan laporan uji restore)
#
# .env di dalam arsip TIDAK ditimpa otomatis (kunci bisa sudah berubah).
# Gunakan --with-env hanya jika memang ingin mengembalikan konfigurasi lama.

set -euo pipefail

APP_DIR="${APP_DIR:-/opt/perpustakaan}"
BACKUP_DIR="${BACKUP_DIR:-/backup}"
PASS_FILE="${PASS_FILE:-/root/backup.pass}"
DB_TARGET="${APP_DIR}/database/database.sqlite"
OWNER="appsvc:www-data"

ASSUME_YES=0
WITH_ENV=0
ARCHIVE=""

for arg in "$@"; do
    case "$arg" in
        --yes|-y)   ASSUME_YES=1 ;;
        --with-env) WITH_ENV=1 ;;
        -*)         echo "Opsi tidak dikenal: $arg" >&2; exit 1 ;;
        *)          ARCHIVE="$arg" ;;
    esac
done

log() { echo "[$(date '+%Y-%m-%d %H:%M:%S')] $*"; }
die() { echo "ERROR: $*" >&2; exit 1; }

START_EPOCH="$(date +%s)"
START_HUMAN="$(date '+%Y-%m-%d %H:%M:%S')"

[[ $EUID -eq 0 ]] || die "Jalankan sebagai root."
command -v sqlite3 >/dev/null || die "sqlite3 tidak terpasang."
[[ -f "$PASS_FILE" ]] || die "File passphrase ${PASS_FILE} tidak ada."
[[ "$(stat -c '%a' "$PASS_FILE")" == "600" ]] || die "Permission ${PASS_FILE} harus 600."

if [[ -z "$ARCHIVE" ]]; then
    ARCHIVE="$(ls -1t "${BACKUP_DIR}"/perpustakaan_*.tar.gz.enc 2>/dev/null | head -1 || true)"
    [[ -n "$ARCHIVE" ]] || die "Tidak ada arsip di ${BACKUP_DIR}."
    log "Arsip tidak diberikan, memakai yang terbaru: ${ARCHIVE}"
fi

[[ -f "$ARCHIVE" ]] || die "Arsip tidak ditemukan: ${ARCHIVE}"

NAME="$(basename "$ARCHIVE")"

log "1/6 Verifikasi SHA-256 terhadap ${BACKUP_DIR}/daftar_hash.txt..."
EXPECTED="$(grep -E "  ${NAME}\$" "${BACKUP_DIR}/daftar_hash.txt" | awk '{print $1}' | head -1 || true)"
[[ -n "$EXPECTED" ]] || die "Entri hash untuk ${NAME} tidak ada. Restore dibatalkan."
ACTUAL="$(sha256sum "$ARCHIVE" | awk '{print $1}')"
if [[ "$EXPECTED" != "$ACTUAL" ]]; then
    die "Hash tidak cocok. Arsip rusak/dimodifikasi.
  expected: ${EXPECTED}
  actual  : ${ACTUAL}"
fi
log "    Hash cocok."

log "2/6 Dekripsi & ekstrak..."
WORK="$(mktemp -d /tmp/perpustakaan_restore.XXXXXX)"
cleanup() {
    # Jangan pernah meninggalkan plaintext database di /tmp.
    find "$WORK" -type f -delete 2>/dev/null || true
    rmdir "$WORK/tree" 2>/dev/null || true
    rm -rf "$WORK"
}
trap cleanup EXIT

openssl enc -d -aes-256-cbc -pbkdf2 \
    -in "$ARCHIVE" \
    -out "${WORK}/backup.tar.gz" \
    -pass "file:${PASS_FILE}"

mkdir -p "${WORK}/tree"
tar -xzf "${WORK}/backup.tar.gz" -C "${WORK}/tree"
[[ -f "${WORK}/tree/db_snapshot.sqlite" ]] || die "Arsip tidak berisi db_snapshot.sqlite."

log "3/6 Integrity check database hasil ekstrak..."
sqlite3 "${WORK}/tree/db_snapshot.sqlite" "PRAGMA integrity_check;" | grep -qx 'ok' \
    || die "Database hasil restore gagal integrity_check."

log "4/6 Ringkasan database:"
sqlite3 "${WORK}/tree/db_snapshot.sqlite" <<'SQL'
.mode column
.headers on
SELECT 'anggota' AS tabel, COUNT(*) AS baris FROM anggota
UNION ALL SELECT 'buku', COUNT(*) FROM buku
UNION ALL SELECT 'peminjaman', COUNT(*) FROM peminjaman;
SQL

if [[ $ASSUME_YES -ne 1 ]]; then
    echo
    read -r -p "Timpa ${DB_TARGET} dengan hasil restore? Ketik YA: " jawab
    [[ "$jawab" == "YA" ]] || { echo "Dibatalkan."; exit 1; }
fi

log "5/6 Menyimpan database lama & memasang hasil restore..."
if [[ -f "$DB_TARGET" ]]; then
    cp -a "$DB_TARGET" "${DB_TARGET}.bak-${START_EPOCH}"
    log "    Database lama: ${DB_TARGET}.bak-${START_EPOCH}"
fi

install -o "${OWNER%%:*}" -g "${OWNER##*:}" -m 640 \
    "${WORK}/tree/db_snapshot.sqlite" "$DB_TARGET"

if [[ $WITH_ENV -eq 1 && -f "${WORK}/tree/.env" ]]; then
    install -o "${OWNER%%:*}" -g "${OWNER##*:}" -m 600 "${WORK}/tree/.env" "${APP_DIR}/.env"
    log "    .env lama dipulihkan (--with-env)."
fi

log "6/6 Membersihkan cache aplikasi (bila PHP tersedia)..."
if command -v php >/dev/null 2>&1; then
    (cd "$APP_DIR" && php artisan config:clear >/dev/null 2>&1 || true)
fi

END_EPOCH="$(date +%s)"
DURASI=$((END_EPOCH - START_EPOCH))

cat <<EOF

Restore selesai.
  Mulai   : ${START_HUMAN}
  Selesai : $(date '+%Y-%m-%d %H:%M:%S')
  Durasi  : ${DURASI} detik
  Sumber  : ${ARCHIVE}
  Target  : ${DB_TARGET} (${OWNER}, 640)

Verifikasi:
  sqlite3 ${DB_TARGET} 'SELECT COUNT(*) FROM anggota;'
  curl -k -o /dev/null -w '%{http_code}\\n' https://<ip-vm>/secure/login
EOF
