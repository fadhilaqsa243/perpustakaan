#!/usr/bin/env bash
# Generate sertifikat self-signed untuk Syarat 4 (HTTPS di VM lokal).
#
# Pemakaian:
#   sudo bash deploy/scripts/setup_ssl.sh [IP_ATAU_DOMAIN]
#
# Contoh:
#   sudo bash deploy/scripts/setup_ssl.sh 192.168.56.10
#
# Hasil:
#   /etc/ssl/perpustakaan/cert.pem  (644)
#   /etc/ssl/perpustakaan/key.pem   (600, hanya root)
#
# Kunci privat TIDAK disimpan di repository. Jangan commit isi /etc/ssl.

set -euo pipefail

TARGET="${1:-}"
CERT_DIR="/etc/ssl/perpustakaan"
DAYS=365

if [[ $EUID -ne 0 ]]; then
    echo "Jalankan sebagai root: sudo bash deploy/scripts/setup_ssl.sh <IP_ATAU_DOMAIN>" >&2
    exit 1
fi

if [[ -z "$TARGET" ]]; then
    echo "IP atau domain VM wajib diberikan." >&2
    echo "Contoh: sudo bash deploy/scripts/setup_ssl.sh 192.168.56.10" >&2
    exit 1
fi

# SAN wajib diisi: browser modern menolak sertifikat tanpa SAN.
# Jika target berupa IP, pakai IP:; jika domain, pakai DNS:.
if [[ "$TARGET" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
    SAN="IP:${TARGET}"
else
    SAN="DNS:${TARGET}"
fi

install -d -m 755 "$CERT_DIR"

echo "[1/3] Membuat sertifikat self-signed untuk ${TARGET} (${DAYS} hari)..."
openssl req -x509 -nodes -newkey rsa:2048 \
    -days "$DAYS" \
    -keyout "${CERT_DIR}/key.pem" \
    -out "${CERT_DIR}/cert.pem" \
    -subj "/C=ID/O=Perpustakaan Mini/CN=${TARGET}" \
    -addext "subjectAltName=${SAN}" \
    -addext "basicConstraints=critical,CA:FALSE"

echo "[2/3] Mengatur permission..."
chmod 600 "${CERT_DIR}/key.pem"
chmod 644 "${CERT_DIR}/cert.pem"
chown root:root "${CERT_DIR}/key.pem" "${CERT_DIR}/cert.pem"

echo "[3/3] Ringkasan sertifikat:"
openssl x509 -in "${CERT_DIR}/cert.pem" -noout -subject -dates -ext subjectAltName

cat <<EOF

Selesai. Langkah berikutnya:
  1. Pasang konfigurasi Nginx: deploy/nginx/perpustakaan.conf
  2. sudo nginx -t && sudo systemctl reload nginx
  3. Bukti: curl -kI https://${TARGET}/  (harus 200/302, bukan error TLS)

Catatan: sertifikat self-signed akan memicu peringatan browser.
Untuk bukti tugas, terima pengecualian sekali, atau impor cert.pem
ke trust store klien.
EOF
