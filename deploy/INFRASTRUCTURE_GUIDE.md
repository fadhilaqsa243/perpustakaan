# Panduan Infrastruktur VM Ubuntu (Syarat 4, 5, 6)

Dokumen ini adalah urutan eksekusi di **VM Ubuntu LTS milik sendiri** (localhost/jaringan lab), bukan di server publik. Semua IP contoh memakai `192.168.56.10` (VM) dan `192.168.56.1` (klien). Ganti sesuai lab Anda.

> **Aturan:** `/vuln/*` tidak boleh aktif di VM. Server wajib memakai `ENABLE_VULN_ROUTES=false`. Demonstrasi celah keamanan hanya di mesin lokal lewat `scripts/serve-vuln.sh` (TICKET-13).

---

## 0. Prasyarat & snapshot

1. Buat **snapshot VM** sebelum mulai.
2. Pastikan akses konsol VM tersedia (bukan hanya SSH), karena langkah SSH/UFW bisa memutus koneksi.
3. Catat IP VM: `ip -4 addr show`.

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx php8.2-fpm php8.2-cli php8.2-sqlite3 php8.2-mbstring \
    php8.2-xml php8.2-curl unzip git ufw openssl nmap
```

> Sesuaikan `php8.2-*` dengan versi PHP yang dipakai. Cek socket FPM dengan `ls /run/php/`.

---

## 1. Deploy aplikasi ke `/opt/perpustakaan`

```bash
sudo mkdir -p /opt/perpustakaan
sudo rsync -a --exclude='.git' --exclude='node_modules' ./ /opt/perpustakaan/
cd /opt/perpustakaan
sudo cp .env.example .env
```

Isi `.env` server (contoh nilai, **jangan commit**):

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://192.168.56.10

ENABLE_VULN_ROUTES=false
SESSION_DRIVER=file
SESSION_HTTP_ONLY=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
```

Generate kunci aplikasi dan kunci enkripsi data (simpan hasil `DATA_ENCRYPTION_KEY` di tempat aman):

```bash
sudo php artisan key:generate
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'   # tempel ke DATA_ENCRYPTION_KEY=
sudo php artisan migrate --force
```

---

## 2. Hardening server (Syarat 5)

```bash
sudo bash deploy/scripts/hardening_server.sh
```

Skrip: membuat `admin_app` (sudo) dan `appsvc` (system, nologin), mengatur `appsvc:www-data` + `.env` 600, menulis drop-in SSH `PermitRootLogin no` / `MaxAuthTries 3`, memvalidasi `sshd -t` sebelum reload.

Setelah selesai, **uji di terminal kedua** sebelum menutup sesi lama:

```bash
ssh admin_app@192.168.56.10
```

### Bukti yang di-screenshot

| Perintah | Harapan |
| :-- | :-- |
| `whoami; date` | `admin_app`, tanggal berjalan (bukan `root`) |
| `ls -l /opt/perpustakaan/.env` | `-rw------- appsvc www-data` |
| `sudo -u appsvc id` | `uid=... appsvc` |
| `sshd -T \| grep -Ei 'permitrootlogin\|maxauthtries'` | `permitrootlogin no`, `maxauthtries 3` |

---

## 3. Sertifikat HTTPS (Syarat 4)

```bash
sudo bash deploy/scripts/setup_ssl.sh 192.168.56.10
```

Menghasilkan `/etc/ssl/perpustakaan/cert.pem` (644) dan `key.pem` (600). Kunci privat tidak pernah masuk repository.

---

## 4. Nginx HTTPS

```bash
sudo cp deploy/nginx/perpustakaan.conf /etc/nginx/sites-available/perpustakaan.conf
sudo ln -sf /etc/nginx/sites-available/perpustakaan.conf /etc/nginx/sites-enabled/perpustakaan.conf
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

Uji:

```bash
curl -kI http://192.168.56.10/        # 301 -> https
curl -kI https://192.168.56.10/       # 200/302, TLS aktif
openssl s_client -connect 192.168.56.10:443 -servername 192.168.56.10 </dev/null 2>/dev/null | openssl x509 -noout -subject -dates
```

### Bukti Syarat 4

- Screenshot browser membuka `https://192.168.56.10/` (ikon gembok / info sertifikat).
- Screenshot `curl -kI http://...` menunjukkan `301`.
- Screenshot hasil `openssl x509` (subject + masa berlaku).

---

## 5. Firewall UFW (Syarat 6)

```bash
sudo bash deploy/scripts/setup_ufw.sh 192.168.56.1
```

### Bukti Syarat 6

```bash
sudo ufw status verbose
```

Dari mesin klien:

```bash
nmap -Pn -p 22,80,443 192.168.56.10
```

Harapan: `22/tcp` open hanya untuk IP klien, `80/tcp` open, `443/tcp` open, port lain `closed`.

---

## 6. Verifikasi akhir di server

```bash
# Mode vuln wajib mati (404), bukan 403.
curl -k -o /dev/null -w '%{http_code}\n' https://192.168.56.10/vuln/login   # 404

# Mode secure hidup.
curl -k -o /dev/null -w '%{http_code}\n' https://192.168.56.10/secure/login # 200

# Header keamanan.
curl -kI https://192.168.56.10/secure/login | grep -Ei 'content-security-policy|x-content-type|x-frame|referrer'

# Cookie sesi (wajib Secure + HttpOnly + SameSite=Lax saat HTTPS).
curl -kI https://192.168.56.10/secure/login | grep -i 'set-cookie'
```

> Jika `Set-Cookie` belum memuat `secure`, periksa `SESSION_SECURE_COOKIE=true` dan bersihkan config cache: `sudo php artisan config:clear`.

---

## 7. Checklist tangkapan layar laporan

| Syarat | Bukti |
| :-- | :-- |
| 4 — HTTPS | URL `https://...` + gembok, `curl -I` 301 dari HTTP, detail sertifikat |
| 5 — Hardening | `whoami; date`, permission `.env`, `sshd -T` dua baris |
| 6 — Firewall | `ufw status verbose`, hasil `nmap` dari klien |
| Tambahan | `/vuln/login` → 404, `/secure/login` → 200, header CSP & cookie |

## 8. Troubleshooting singkat

| Gejala | Penyebab umum | Perbaikan |
| :-- | :-- | :-- |
| 502 Bad Gateway | socket FPM beda versi | sesuaikan `fastcgi_pass` di `deploy/nginx/perpustakaan.conf` |
| 403 di semua halaman | permission `storage/` | `sudo chown -R appsvc:www-data /opt/perpustakaan/storage` |
| Halaman putih | `APP_DEBUG=false` + error | cek `/var/log/nginx/perpustakaan.error.log` dan `storage/logs/laravel.log` |
| SSH terputus setelah UFW | IP klien salah | buka konsol VM, `sudo ufw allow from <ip-benar> to any port 22`, atau `sudo ufw disable` |
| Cookie tidak `Secure` | `.env` salah / config cache | set `SESSION_SECURE_COOKIE=true`, `php artisan config:clear` |
