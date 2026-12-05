#!/usr/bin/env bash
# Hardening server Ubuntu untuk Syarat 5.
#
# SEBELUM MENJALANKAN: buat snapshot VM. Skrip ini mengubah user, izin file,
# dan konfigurasi SSH; kesalahan bisa membuat Anda terkunci dari server.
#
# Pemakaian (wajib root):
#   sudo bash deploy/scripts/hardening_server.sh
#
# Efek:
#   - user admin_app  : sudo, shell login (untuk administrasi)
#   - user appsvc     : system, tanpa home, nologin (pemilik aplikasi)
#   - /opt/perpustakaan dimiliki appsvc:www-data, .env 600
#   - SSH: PermitRootLogin no, MaxAuthTries 3 (drop-in, bukan edit global)
#   - Validasi `sshd -t` sebelum reload agar tidak mengunci diri sendiri

set -euo pipefail

APP_DIR="/opt/perpustakaan"
SSHD_DROPIN="/etc/ssh/sshd_config.d/99-perpustakaan.conf"

if [[ $EUID -ne 0 ]]; then
    echo "Jalankan sebagai root: sudo bash deploy/scripts/hardening_server.sh" >&2
    exit 1
fi

echo "=============================================================="
echo " PERHATIAN: buat snapshot VM terlebih dahulu (VirtualBox/VMware)."
echo " Pastikan Anda punya akses konsol VM jika SSH terputus."
echo "=============================================================="
read -r -p "Ketik YA untuk melanjutkan: " jawab
[[ "$jawab" == "YA" ]] || { echo "Dibatalkan."; exit 1; }

if [[ ! -d "$APP_DIR" ]]; then
    echo "Direktori aplikasi ${APP_DIR} tidak ditemukan." >&2
    echo "Clone/deploy aplikasi ke ${APP_DIR} terlebih dahulu." >&2
    exit 1
fi

echo "[1/5] Membuat user admin_app (sudo) dan appsvc (service account)..."
if ! id admin_app >/dev/null 2>&1; then
    adduser --gecos "Administrator Aplikasi" --disabled-password admin_app
    usermod -aG sudo admin_app
    echo "  - Set password admin_app: passwd admin_app"
else
    echo "  - admin_app sudah ada, dilewati."
fi

if ! id appsvc >/dev/null 2>&1; then
    adduser --system --no-create-home --shell /usr/sbin/nologin --group appsvc
else
    echo "  - appsvc sudah ada, dilewati."
fi

echo "[2/5] Mengatur kepemilikan dan permission aplikasi..."
chown -R appsvc:www-data "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 750 {} \;
find "$APP_DIR" -type f -exec chmod 640 {} \;

# .env hanya boleh dibaca pemilik dan grup aplikasi.
if [[ -f "$APP_DIR/.env" ]]; then
    chown appsvc:www-data "$APP_DIR/.env"
    chmod 600 "$APP_DIR/.env"
fi

# Storage dan cache harus bisa ditulis proses FPM.
chmod -R ug+rwX "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" 2>/dev/null || true

# Tidak ada akses tulis untuk "other".
chmod -R o-w "$APP_DIR"

echo "[3/5] Menulis hardening SSH (drop-in)..."
install -d -m 755 "$(dirname "$SSHD_DROPIN")"
cat > "$SSHD_DROPIN" <<'EOF'
# Perpustakaan Mini — hardening SSH (Syarat 5)
PermitRootLogin no
MaxAuthTries 3
PasswordAuthentication yes
X11Forwarding no
EOF

echo "[4/5] Memvalidasi konfigurasi SSH..."
if ! sshd -t; then
    echo "Konfigurasi SSH tidak valid. Drop-in dihapus agar tidak mengunci akses." >&2
    rm -f "$SSHD_DROPIN"
    exit 1
fi

systemctl reload ssh 2>/dev/null || systemctl reload sshd

echo "[5/5] Ringkasan bukti:"
echo "----------------------------------------"
echo "whoami; date"
echo "  $ whoami"
echo "  $(whoami)"
echo "  $(date)"
echo "ls -l ${APP_DIR}/.env"
ls -l "${APP_DIR}/.env" 2>/dev/null || echo "  (.env belum ada)"
echo "sshd -T | grep -E 'permitrootlogin|maxauthtries'"
sshd -T 2>/dev/null | grep -E 'permitrootlogin|maxauthtries' || true
echo "----------------------------------------"

cat <<'EOF'

Selesai. Jangan logout sebelum menguji login user baru di terminal kedua:
    ssh admin_app@<ip-vm>

Simpan tangkapan layar:
  - `whoami; date` sebagai bukti user non-root
  - `ls -l /opt/perpustakaan/.env` (harus -rw------- appsvc www-data)
  - `sshd -T | grep -E 'permitrootlogin|maxauthtries'`
EOF
