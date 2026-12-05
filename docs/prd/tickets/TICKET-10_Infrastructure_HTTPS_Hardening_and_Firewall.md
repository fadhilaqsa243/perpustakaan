# TICKET-10: Infrastruktur VM: HTTPS Nginx, Linux Hardening, & UFW

- **Dependensi:** `TICKET-09`
- **Syarat Terkait:** Syarat 4 (HTTPS), Syarat 5 (Linux Hardening), Syarat 6 (Firewall UFW)
- **Saran Commit Message:** `ops: add nginx https config, linux hardening guide, and ufw firewall scripts`

## 1. Tujuan
Menyediakan file konfigurasi dan skrip dokumentasi siap pakai untuk deployment aplikasi Laravel di VM Ubuntu LTS yang memenuhi Syarat 4, 5, dan 6.

## 2. Ruang Lingkup & File yang Dibuat/Diubah
- `deploy/nginx/perpustakaan.conf` (Nginx reverse proxy HTTPS + redirect HTTP 80 -> 443)
- `deploy/scripts/setup_ssl.sh` (Generate self-signed cert OpenSSL + `chmod 600`)
- `deploy/scripts/hardening_server.sh` (Template langkah pembuatan user `admin_app`, `appsvc`, permission `.env` 600, hardening SSH)
- `deploy/scripts/setup_ufw.sh` (Konfigurasi UFW default deny + allow 22 dari IP klien + allow 443)
- `deploy/INFRASTRUCTURE_GUIDE.md` (Panduan eksekusi step-by-step di VM Ubuntu + perintah bukti `whoami; date`, `nmap`, `sshd -T`, `ufw status verbose`)

## 3. Spesifikasi Teknis
1. **Nginx HTTPS (`deploy/nginx/perpustakaan.conf`):**
   - Server block port 80: `return 301 https://$host$request_uri;`
   - Server block port 443 ssl: arahkan ke `/opt/perpustakaan/public`, gunakan `fastcgi_pass unix:/run/php/php8.2-fpm.sock;` (sesuaikan versi PHP), sertifikat `/etc/ssl/perpustakaan/cert.pem` dan kunci `/etc/ssl/perpustakaan/key.pem`.
   - Atur `ENABLE_VULN_ROUTES=false` dan `SESSION_SECURE_COOKIE=true` di `.env` server VM.
2. **Hardening (`hardening_server.sh`):**
   - Ingatkan untuk **membuat snapshot VM terlebih dahulu**.
   - Buat user `admin_app` (sudo) dan `appsvc` (`--system --no-create-home --shell /usr/sbin/nologin`).
   - `chown -R appsvc:www-data /opt/perpustakaan`, `chmod 600 /opt/perpustakaan/.env`, `chmod -R o-w /opt/perpustakaan`.
   - SSH: `PermitRootLogin no`, `MaxAuthTries 3`.
3. **Firewall (`setup_ufw.sh`):**
   - `ufw default deny incoming`
   - `ufw default allow outgoing`
   - `ufw allow from <IP_KLIEN> to any port 22 proto tcp`
   - `ufw allow 443/tcp`
   - `ufw enable`

## 4. Kriteria Penerimaan (Acceptance Criteria)
- [x] Seluruh file konfigurasi dan skrip di folder `deploy/` rapi, memiliki komentar jelas, dan tidak mengandung kunci privat atau password nyata.
- [x] `deploy/INFRASTRUCTURE_GUIDE.md` memuat urutan perintah untuk mengambil bukti tangkapan layar Syarat 4, 5, dan 6.

## 5. Langkah Verifikasi
```bash
bash -n deploy/scripts/setup_ssl.sh
bash -n deploy/scripts/hardening_server.sh
bash -n deploy/scripts/setup_ufw.sh
```

## 6. Prompt Siap Pakai untuk AI Agent
> Kerjakan `tickets/TICKET-10_Infrastructure_HTTPS_Hardening_and_Firewall.md`. Buat file konfigurasi Nginx HTTPS, skrip SSL/Hardening/UFW, dan panduan `deploy/INFRASTRUCTURE_GUIDE.md` untuk deployment di VM Ubuntu LTS.
