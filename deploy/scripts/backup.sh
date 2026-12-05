#!/usr/bin/env bash
# Backup harian terenkripsi — Syarat 7.
#
# Pemakaian (root, biasanya lewat cron):
#   sudo /opt/perpustakaan/deploy/scripts/backup.sh
#
# Variabel yang bisa dioverride:
#   APP_DIR      default /opt/perpustakaan
#   BACKUP_DIR   default /backup
#   PASS_FILE    default /root/backup.pass   (chmod 600, TIDAK di repository)
#   RETENTION    default 14 (hari)
#
# Hasil:
#   /backup/perpustakaan_<tanggal>.tar.gz.enc   arsip terenkripsi AES-256-CBC+PBKDF2
#   /backup/daftar_hash.txt                     SHA-256 tiap arsip
#
# Catatan: passphrase dibaca dari file, tidak pernah ditulis di skrip.
# Kehilangan PASS_FILE = arsip tidak bisa dipulihkan. Simpan salinan di tempat aman.

set -euo pipefail

APP_DIR="${APP_DIR:-/opt/perpustakaan}"
BACKUP_DIR="${BACKUP_DIR:-/backup}"
PASS_FILE="${PASS_FILE:-/root/backup.pass}"
RETENTION="${RETENTION:-14}"
SYNC_TARGET="${SYNC_TARGET:-}"
STAMP="$(date +%Y%m%d_%H%M%S)"

log() { echo "[$(date '+%Y-%m-%d %H:%M:%S')] $*"; }
die() { echo "ERROR: $*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || die "Jalankan sebagai root (cron memakai root)."
command -v sqlite3 >/dev/null || die "sqlite3 tidak terpasang (apt install sqlite3)."
command -v openssl >/dev/null || die "openssl tidak tersedia."
[[ -f "${APP_DIR}/database/database.sqlite" ]] || die "Database ${APP_DIR}/database/database.sqlite tidak ditemukan."
[[ -f "$PASS_FILE" ]] || die "File passphrase ${PASS_FILE} tidak ada. Buat: openssl rand -base64 48 > ${PASS_FILE} && chmod 600 ${PASS_FILE}"

PERM="$(stat -c '%a' "$PASS_FILE")"
[[ "$PERM" == "600" ]] || die "Permission ${PASS_FILE} harus 600 (sekarang ${PERM})."

mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"

WORK="$(mktemp -d /tmp/perpustakaan_backup.XXXXXX)"
trap 'rm -rf "$WORK"' EXIT

log "1/6 Snapshot SQLite konsisten (.backup)..."
sqlite3 "${APP_DIR}/database/database.sqlite" ".backup '${WORK}/db_snapshot.sqlite'"
sqlite3 "${WORK}/db_snapshot.sqlite" "PRAGMA integrity_check;" | grep -qx 'ok' \
    || die "Snapshot database gagal integrity_check."

log "2/6 Menyiapkan konfigurasi..."
[[ -f "${APP_DIR}/.env" ]] && cp "${APP_DIR}/.env" "${WORK}/.env"

# Folder unggahan tidak dipakai aplikasi ini, tetapi disertakan bila nanti ada.
EXTRA=()
if [[ -d "${APP_DIR}/storage/app/public" ]] && [[ -n "$(ls -A "${APP_DIR}/storage/app/public" 2>/dev/null)" ]]; then
    cp -a "${APP_DIR}/storage/app/public" "${WORK}/uploads"
    EXTRA+=("uploads")
fi

log "3/6 Membuat arsip tar.gz..."
TARBALL="${WORK}/backup_${STAMP}.tar.gz"
tar -czf "$TARBALL" -C "$WORK" db_snapshot.sqlite $( [[ -f "${WORK}/.env" ]] && echo .env ) "${EXTRA[@]}"

log "4/6 Enkripsi AES-256-CBC + PBKDF2..."
ENC_FILE="${BACKUP_DIR}/perpustakaan_${STAMP}.tar.gz.enc"
openssl enc -aes-256-cbc -pbkdf2 -salt \
    -in "$TARBALL" \
    -out "$ENC_FILE" \
    -pass "file:${PASS_FILE}"
chmod 600 "$ENC_FILE"

log "5/6 Mencatat SHA-256..."
(
    cd "$BACKUP_DIR"
    sha256sum "$(basename "$ENC_FILE")" >> daftar_hash.txt
    chmod 600 daftar_hash.txt
)

log "6/6 Housekeeping (retensi ${RETENTION} hari)..."
find "$BACKUP_DIR" -maxdepth 1 -name 'perpustakaan_*.tar.gz.enc' -type f -mtime "+${RETENTION}" -print -delete
# Buang entri hash untuk arsip yang sudah dihapus agar daftar tetap akurat.
if [[ -f "${BACKUP_DIR}/daftar_hash.txt" ]]; then
    TMP_HASH="${BACKUP_DIR}/daftar_hash.txt.tmp"
    : > "$TMP_HASH"
    while read -r hash nama; do
        [[ -n "${nama:-}" ]] || continue
        [[ -f "${BACKUP_DIR}/${nama}" ]] && echo "${hash}  ${nama}" >> "$TMP_HASH"
    done < "${BACKUP_DIR}/daftar_hash.txt"
    mv "$TMP_HASH" "${BACKUP_DIR}/daftar_hash.txt"
    chmod 600 "${BACKUP_DIR}/daftar_hash.txt"
fi

log "Selesai: ${ENC_FILE} ($(du -h "$ENC_FILE" | cut -f1))"

# Salinan ke lokasi terpisah (opsional). Contoh:
#   SYNC_TARGET="user@host-lain:/backup/perpustakaan/" sudo -E deploy/scripts/backup.sh
if [[ -n "$SYNC_TARGET" ]]; then
    log "Menyalin ke ${SYNC_TARGET}..."
    rsync -az --chmod=600 "$ENC_FILE" "$SYNC_TARGET"
    log "Salinan terkirim."
else
    log "SYNC_TARGET kosong — arsip hanya ada di ${BACKUP_DIR}."
    log "Contoh salinan manual: scp ${ENC_FILE} user@host-lain:/backup/"
fi
