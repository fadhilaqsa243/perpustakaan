# Setup Project di Linux (Langkah demi Langkah)

Panduan menjalankan project **dari nol di VM Ubuntu/Debian**, lengkap dengan perintah tiap langkah.

Screenshot hanya diambil di **6 titik bukti** di bawah ini. Fase lain adalah setup/demo dan tidak perlu screenshot.

| # | Bukti | Dijalankan dari | Perintah | File |
| :-: | :-- | :-- | :-- | :-- |
| 1 | nmap **sebelum** UFW | Windows CMD | `scripts\bukti\nmap.bat <ip-vm>` | `bukti-nmap-sebelum.png` |
| 2 | nmap **sesudah** UFW | Windows CMD | `scripts\bukti\nmap.bat <ip-vm>` | `bukti-nmap-sesudah.png` |
| 3 | DB **sebelum** dihapus | Linux VM | `sudo bash scripts/bukti/db-sebelum.sh` | `bukti-db-sebelum.png` |
| 4 | DB **sesudah** dihapus | Linux VM | `sudo bash scripts/bukti/db-hapus.sh` | `bukti-db-sesudah-hapus.png` |
| 5 | DB **sesudah restore** | Linux VM | `sudo bash scripts/bukti/db-restore.sh` | `bukti-db-restore.png` |
| 6 | DB **ter-hash** (paling akhir) | Linux VM | `sudo bash scripts/bukti/db-lihat.sh` | `bukti-db-hash.png` |

> **Runner mode vulnerable:** `scripts/serve-vuln.sh` (Linux) dan `scripts/serve-vuln.bat` (Windows) berasal dari **TICKET-13**. Dipakai apa adanya.

---

## Aturan pakai dokumen

1. Jalankan blok perintah berurutan. Jangan lompat.
2. Saat menemukan **⏸ STOP — BUKTI**, jalankan perintahnya, screenshot **terminal beserta outputnya**, simpan dengan nama file di tabel, baru lanjut.
3. Script bukti sudah mencetak `whoami; date` sendiri.
4. Jangan pernah menampilkan nilai `APP_KEY`/`DATA_ENCRYPTION_KEY`/`backup.pass` di screenshot.
5. Semua script bukti ada di `scripts/bukti/` — lihat `scripts/bukti/README.md`.

Konvensi: `PROJECT="$HOME/perpustakaan"` (ganti bila perlu). Untuk server produksi dipakai `/opt/perpustakaan`.

---

## FASE 1 — Prasyarat sistem

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y git unzip curl sqlite3 \
  php8.3-cli php8.3-sqlite3 php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip
```

Ubuntu 22.04 masih memakai PHP 8.1 (project butuh 8.2+). Bila `php -v` < 8.2:

```bash
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.2-cli php8.2-sqlite3 php8.2-mbstring php8.2-xml php8.2-curl php8.2-zip
sudo update-alternatives --set php /usr/bin/php8.2
```

Composer:

```bash
curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
sudo php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
composer --version
```

Cek:

```bash
php -v
php -m | grep -E 'openssl|pdo_sqlite|mbstring|xml|curl'
```

---

## FASE 2 — Ambil kode & dependensi

Pilih salah satu:

```bash
# Opsi A: clone dari repo lokal Anda (tanpa remote pihak lain)
git clone /path/ke/salinan/PRD_Perpustakaan_NIM61 "$PROJECT"

# Opsi B: salin dari mesin lain
# scp -r user@host-lama:/path/PRD_Perpustakaan_NIM61 "$PROJECT"

# Opsi C: dari arsip zip
# unzip PRD_Perpustakaan_NIM61.zip -d "$HOME" && mv "$HOME/PRD_Perpustakaan_NIM61" "$PROJECT"
```

```bash
cd "$PROJECT"
composer install --no-interaction --prefer-dist
```

---

## FASE 3 — Konfigurasi `.env`

```bash
cd "$PROJECT"
cp .env.example .env

# APP_KEY
php artisan key:generate

# DATA_ENCRYPTION_KEY: 64 hex. Tempel hasilnya ke .env (baris DATA_ENCRYPTION_KEY=)
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Edit `.env` (nano/vim), nilai lokal:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

ENABLE_VULN_ROUTES=true

DB_CONNECTION=sqlite

# WAJIB false saat lokal HTTP, jika tidak cookie sesi tidak terkirim dan login gagal.
SESSION_DRIVER=file
SESSION_HTTP_ONLY=true
SESSION_SECURE_COOKIE=false
SESSION_SAME_SITE=lax
```

Verifikasi tanpa membocorkan nilai:

```bash
grep -c '^APP_KEY=base64:' .env                       # 1
grep -Ec '^DATA_ENCRYPTION_KEY=[0-9a-f]{64}$' .env    # 1
php artisan config:clear
```

> `SESSION_SECURE_COOKIE` dikembalikan ke `true` saat HTTPS (FASE 8).

---

## FASE 4 — Database & data uji

```bash
cd "$PROJECT"
touch database/database.sqlite
php artisan migrate:fresh --seed
```

Cek isi:

```bash
sqlite3 database/database.sqlite "SELECT id, nama, email, role FROM anggota;"
sqlite3 database/database.sqlite "SELECT id, anggota_id, buku_id, status FROM peminjaman;"
```

Harapan: 3 anggota (id 1 admin, 2 Fadil, 3 Siti), 5 buku, 2 peminjaman (#1 Fadil, #2 Siti).

### Akun uji (hasil seeder)

| Email | Password | Role | Dipakai untuk |
| :-- | :-- | :-- | :-- |
| `admin@perpus.test` | `fadil12345678` | admin | CRUD semua data |
| `fadil@perpus.test` | `fadil12345678` | anggota | penyerang (SQLi/XSS/IDOR) |
| `siti@perpus.test` | `fadil12345678` | anggota | pemilik data target IDOR |

Login lewat `/secure/login` (atau `/vuln/login` saat mode vulnerable). Password tersimpan sebagai hash bcrypt, bukan plaintext.

---

## FASE 5 — Uji otomatis

```bash
cd "$PROJECT"
php artisan test
```

Harapan: `49 passed`, tanpa `FAIL`.

---

## FASE 6 — Mode secure (port 8000)

Terminal 1:

```bash
cd "$PROJECT"
bash scripts/serve-secure.sh
```

Skrip memverifikasi `/secure/login` 200 dan `/vuln/test` 404, lalu menahan server. Karena mode vulnerable nonaktif, beranda `/` juga dialihkan ke `/secure/login`.

Terminal 2 (opsional, untuk demo):

```bash
S=http://127.0.0.1:8000; V=http://127.0.0.1:8001
token() { grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//'; }
login() { local t; t=$(curl -s -c "$4" "$1/login" | token)
  curl -s -b "$4" -c "$4" -o /dev/null -w '%{http_code} -> %{redirect_url}\n' \
    --data-urlencode "_token=$t" --data-urlencode "email=$2" --data-urlencode "password=$3" "$1/login"; }

login "$S/secure" admin@perpus.test 'fadil12345678' /tmp/admin.jar
login "$S/secure" fadil@perpus.test 'fadil12345678'  /tmp/fadil.jar
```

---

## FASE 7 — Mode vulnerable (port 8001)

Buktikan runner tidak mengubah `.env` dan hanya membuka loopback:

```bash
md5sum .env
bash scripts/serve-vuln.sh > /tmp/serve-vuln.log 2>&1 & PID=$!; sleep 6
curl -s -o /dev/null -w '/vuln/test => %{http_code}\n' "$V/vuln/test"
ss -ltnp | grep -E ':(8000|8001)'
kill "$PID"; wait "$PID" 2>/dev/null
md5sum .env
```

`/vuln/test => 200`, listener `127.0.0.1:8001`, dan `md5sum` `.env` sama.

Nyalakan server untuk demo:

```bash
cd "$PROJECT"
bash scripts/serve-vuln.sh
```

Demo cepat (opsional, untuk video — tanpa screenshot):

```bash
login "$V/vuln" fadil@perpus.test 'fadil12345678' /tmp/fadilv.jar

# SQLi pencarian: 5 buku di vuln, 0 di secure
curl -s -b /tmp/fadilv.jar "$V/vuln/buku?q=%27%20OR%20%271%27%3D%271" | grep -c 'BK-00'
curl -s -b /tmp/admin.jar  "$S/secure/buku?q=%27%20OR%20%271%27%3D%271" | grep -c 'BK-00'

# IDOR: 200 (data Siti) di vuln, 403 di secure
curl -s -o /dev/null -w '%{http_code}\n' -b /tmp/fadilv.jar "$V/vuln/peminjaman/2"
curl -s -o /dev/null -w '%{http_code}\n' -b /tmp/fadil.jar  "$S/secure/peminjaman/2"
```

**Hentikan server lokal** (`Ctrl+C` di terminal 8000 dan 8001) sebelum FASE 8.

---

## FASE 8 — VM: deploy ke `/opt/perpustakaan` + HTTPS Nginx

Mulai fase ini aplikasi dipasang di `/opt/perpustakaan` (lokasi yang dipakai `backup.sh`/`restore.sh`). `.env` dan `database.sqlite` ikut tersalin supaya `APP_KEY`/`DATA_ENCRYPTION_KEY` cocok dengan data yang sudah ada.

```bash
sudo mkdir -p /opt/perpustakaan
sudo rsync -a --exclude='.git' --exclude='node_modules' "$PROJECT"/ /opt/perpustakaan/
cd /opt/perpustakaan
sudo bash deploy/scripts/setup_ssl.sh "$(hostname -I | awk '{print $1}')"
sudo cp deploy/nginx/perpustakaan.conf /etc/nginx/sites-available/perpustakaan.conf
sudo ln -sf /etc/nginx/sites-available/perpustakaan.conf /etc/nginx/sites-enabled/perpustakaan.conf
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

Set `.env` server: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<ip-vm>`, `ENABLE_VULN_ROUTES=false`, `SESSION_SECURE_COOKIE=true`.

Dengan `ENABLE_VULN_ROUTES=false`, VM **hanya menjalankan mode aman**: `/vuln/*` selalu 404, beranda `/` dialihkan ke `/secure/login`, dan tautan Mode Vulnerable tidak dirender. Lalu:

```bash
sudo php artisan config:clear
IP=$(hostname -I | awk '{print $1}')
curl -k -o /dev/null -w 'beranda => %{http_code} -> %{redirect_url}\n' "https://$IP/"   # 302 -> /secure/login
curl -k -o /dev/null -w 'secure  => %{http_code}\n' "https://$IP/secure/login"          # 200
curl -k -o /dev/null -w 'vuln    => %{http_code}\n' "https://$IP/vuln/login"            # 404
curl -k -s "https://$IP/secure/login" | grep -c '/vuln/login'                           # 0
```

---

## FASE 9 — Hardening server

```bash
cd /opt/perpustakaan
sudo bash deploy/scripts/hardening_server.sh      # buat snapshot VM dulu
ssh admin_app@"<ip-vm>"                           # uji di terminal kedua
```

---

## FASE 10 — Firewall UFW + bukti nmap

Prasyarat: Nginx sudah jalan (FASE 8) dan server lokal sudah dihentikan.

### 10.1 Bukti nmap SEBELUM UFW (dari Windows)

> ### ⏸ STOP — BUKTI #1
> Buka **CMD di Windows**, dari folder project:
> ```bat
> scripts\bukti\nmap.bat <ip-vm>
> ```
> - Yang harus terlihat: port 22/80/443 `open`, port lain (`3306`, `5432`, `6379`, `8000`, `8080`, `9000`) **`closed`** — belum ada firewall.
> - Simpan: `bukti-nmap-sebelum.png`

### 10.2 Aktifkan UFW (di Linux VM)

```bash
cd "$PROJECT"
sudo bash deploy/scripts/setup_ufw.sh "<ip-klien>"
sudo ufw status verbose
```

### 10.3 Bukti nmap SESUDAH UFW (dari Windows)

> ### ⏸ STOP — BUKTI #2
> Jalankan perintah yang **sama** dari CMD Windows:
> ```bat
> scripts\bukti\nmap.bat <ip-vm>
> ```
> - Yang harus terlihat: 22/80/443 tetap `open`, port lain berubah menjadi **`filtered`**.
> - Simpan: `bukti-nmap-sesudah.png`

---

## FASE 11 — Backup + bukti database

```bash
cd /opt/perpustakaan
sudo sh -c 'openssl rand -base64 48 > /root/backup.pass && chmod 600 /root/backup.pass'
sudo deploy/scripts/backup.sh
sudo ls -l /backup
```

> ### ⏸ STOP — BUKTI #3 (sebelum dihapus)
> ```bash
> sudo bash scripts/bukti/db-sebelum.sh
> ```
> - Yang harus terlihat: `peminjaman sebelum dihapus: 2`.
> - Simpan: `bukti-db-sebelum.png`

> ### ⏸ STOP — BUKTI #4 (sesudah dihapus)
> ```bash
> sudo bash scripts/bukti/db-hapus.sh
> ```
> - Yang harus terlihat: `peminjaman sesudah dihapus: 1`.
> - Simpan: `bukti-db-sesudah-hapus.png`

> ### ⏸ STOP — BUKTI #5 (sesudah restore)
> ```bash
> sudo bash scripts/bukti/db-restore.sh
> ```
> - Yang harus terlihat: output `restore.sh` (hash cocok, durasi) lalu `peminjaman sesudah restore: 2`.
> - Simpan: `bukti-db-restore.png`

---

## FASE 12 — Verifikasi akhir repo

Jalankan di **salinan repo** (`$PROJECT`), bukan di `/opt/perpustakaan` yang tanpa `.git`.

```bash
cd "$PROJECT"
git log --oneline | wc -l                     # >= 10
git ls-files | grep -E "\.env$|\.pem$|\.key$|\.sqlite$|\.enc$" || echo "AMAN"
php artisan test
```

---

## FASE 13 — Bukti paling akhir: database ter-hash

> ### ⏸ STOP — BUKTI #6 (paling akhir)
> ```bash
> cd /opt/perpustakaan
> sudo bash scripts/bukti/db-lihat.sh
> ```
> - Yang harus terlihat: kolom `password_hash` berawalan `$2y$...` (bukan password asli) dan `no_telepon_enc` berupa base64 acak (bukan `08...`).
> - Simpan: `bukti-db-hash.png`

---

## Catatan penting

| Topik | Catatan |
| :-- | :-- |
| Login gagal di localhost HTTP | `SESSION_SECURE_COOKIE` masih `true` → set `false`, `php artisan config:clear` |
| `/vuln/*` 404 | normal jika `ENABLE_VULN_ROUTES=false` atau akses bukan dari loopback |
| nmap sebelum vs sesudah | sebelum = `closed`, sesudah = `filtered`; 22/80/443 tetap `open` |
| `db-restore.sh` gagal | pastikan `/backup/perpustakaan_*.tar.gz.enc` dan `/root/backup.pass` (600) ada |
| Port bentrok | `ss -ltnp \| grep -E ':(8000\|8001)'`, hentikan pid lama |
| Seeder gagal karena kunci | `DATA_ENCRYPTION_KEY` belum diisi 64 hex |
| Deploy ulang | `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `config:cache` |
