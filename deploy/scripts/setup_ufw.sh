#!/usr/bin/env bash
# Konfigurasi UFW untuk Syarat 6.
#
# Pemakaian (wajib root):
#   sudo bash deploy/scripts/setup_ufw.sh <IP_KLIEN>
#
# Contoh:
#   sudo bash deploy/scripts/setup_ufw.sh 192.168.56.1
#
# Aturan:
#   - default deny incoming, allow outgoing
#   - SSH (22/tcp) hanya dari IP klien
#   - HTTPS (443/tcp) terbuka
#   - HTTP (80/tcp) terbuka hanya untuk redirect ke HTTPS
#
# PERINGATAN: jika IP klien salah, SSH akan terputus. Pastikan akses konsol VM
# tersedia sebelum menjalankan.

set -euo pipefail

CLIENT_IP="${1:-}"

if [[ $EUID -ne 0 ]]; then
    echo "Jalankan sebagai root: sudo bash deploy/scripts/setup_ufw.sh <IP_KLIEN>" >&2
    exit 1
fi

if [[ -z "$CLIENT_IP" ]]; then
    echo "IP klien wajib diberikan agar SSH tidak terbuka ke semua host." >&2
    echo "Contoh: sudo bash deploy/scripts/setup_ufw.sh 192.168.56.1" >&2
    exit 1
fi

if ! [[ "$CLIENT_IP" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
    echo "Format IP tidak valid: ${CLIENT_IP}" >&2
    exit 1
fi

if ! command -v ufw >/dev/null 2>&1; then
    echo "[0/6] UFW belum terpasang, menginstal..."
    apt-get update -qq
    DEBIAN_FRONTEND=noninteractive apt-get install -y ufw
fi

echo "Aturan yang akan dipasang:"
echo "  default deny incoming / allow outgoing"
echo "  allow from ${CLIENT_IP} to any port 22 proto tcp"
echo "  allow 80/tcp   (redirect ke HTTPS)"
echo "  allow 443/tcp  (HTTPS)"
read -r -p "Ketik YA untuk melanjutkan: " jawab
[[ "$jawab" == "YA" ]] || { echo "Dibatalkan."; exit 1; }

echo "[1/6] Reset ke kebijakan default..."
ufw --force reset

echo "[2/6] Kebijakan default..."
ufw default deny incoming
ufw default allow outgoing

echo "[3/6] SSH hanya dari ${CLIENT_IP}..."
ufw allow from "${CLIENT_IP}" to any port 22 proto tcp comment 'SSH admin'

echo "[4/6] Port web..."
ufw allow 80/tcp comment 'HTTP redirect ke HTTPS'
ufw allow 443/tcp comment 'HTTPS'

echo "[5/6] Mengaktifkan UFW..."
ufw --force enable

echo "[6/6] Status akhir:"
ufw status verbose

cat <<EOF

Selesai. Bukti untuk laporan:
  sudo ufw status verbose

Uji dari mesin klien (bukan dari VM):
  nmap -Pn -p 22,80,443 <ip-vm>
Harapan:
  - 22/tcp  open  hanya jika dijalankan dari ${CLIENT_IP}
  - 80/tcp  open
  - 443/tcp open

Untuk menutup sementara saat demo: sudo ufw disable
Untuk membuka kembali       : sudo ufw enable
EOF
