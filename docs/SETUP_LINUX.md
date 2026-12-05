# Setup Project di Linux (Langkah demi Langkah)

Panduan menjalankan project **dari nol di VM Ubuntu/Debian**, lengkap dengan perintah tiap langkah. Semua bukti screenshot diambil dari **output terminal Linux** — tidak perlu browser. Dokumen ini **berhenti di setiap titik bukti**: jangan lanjut sebelum screenshot tersimpan.

> **Tentang runner mode vulnerable:** script Windows `scripts/serve-vuln.bat` dibuat oleh **TICKET-13** (`docs/prd/tickets/TICKET-13_Vulnerable_Mode_Runner_Script.md`). Versi Linux `scripts/serve-vuln.sh` berasal dari ticket yang sama; dipakai apa adanya tanpa diubah.

---

## Aturan pakai dokumen

1. Jalankan blok perintah berurutan. Jangan lompat.
2. Setiap kali menemukan blok **⏸ STOP — BUKTI**, hentikan pekerjaan, jalankan perintah yang tertulis, screenshot **terminal beserta outputnya**, simpan dengan nama yang disarankan, baru lanjut.
3. Sebelum screenshot, pastikan `whoami; date` ada di terminal yang sama. Perintahnya sudah disertakan di setiap blok bukti.
4. Jangan pernah menampilkan nilai `APP_KEY`/`DATA_ENCRYPTION_KEY`/`backup.pass` di screenshot.
5. Bukti berupa output `curl`/`sqlite3`/`openssl`/`ss`/`nmap`/`git` — bukan tampilan browser.
6. Daftar bukti lengkap: `docs/CHECKLIST_LAPORAN_DAN_VIDEO.md`.

Konvensi: `PROJECT="$HOME/perpustakaan"` (ganti bila perlu).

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

Semua ekstensi harus muncul. Belum ada screenshot di fase ini.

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

Jika muncul error ekstensi, ulangi FASE 1 sesuai paket yang disebut.

> ### ⏸ STOP — BUKTI #1 (tabel risiko)
> ```bash
> whoami; date
> less docs/SYARAT_01_TABEL_RISIKO.md
> ```
> - Yang harus terlihat: minimal 5 aset, kolom CIA, pemetaan Syarat 2–10, dan paragraf risiko tertinggi. Tekan `q` setelah selesai.
> - Simpan: `bukti-01-tabel-risiko.png`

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

Tidak ada screenshot di fase ini.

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

Sekalian cek hash & enkripsi (dipakai sebagai bukti di FASE 6):

```bash
sqlite3 database/database.sqlite "SELECT email, substr(password,1,29) FROM anggota;"
sqlite3 database/database.sqlite "SELECT email, substr(no_telepon,1,40) FROM anggota;"
```

Password harus berawalan `$2y$...`; `no_telepon` harus base64 acak, bukan `08...`.

---

## FASE 5 — Uji otomatis

```bash
cd "$PROJECT"
php artisan test
```

Harapan: `46 passed` (angka bisa bertambah bila ada test baru), tanpa `FAIL`.

> ### ⏸ STOP — BUKTI #25
> Jalankan di terminal:
> ```bash
> whoami; date
> php artisan test
> ```
> - Yang harus terlihat: baris `Tests: ... passed` dan tidak ada `FAIL`.
> - Simpan: `bukti-25-phpunit-hijau.png`

> ### ⏸ STOP — BUKTI #5 (dua enkripsi nomor sama ≠ ciphertext)
> ```bash
> whoami; date
> php artisan test --filter=AesGcmTest
> ```
> - Yang harus terlihat: 6 test lulus, termasuk `nonce acak membuat ciphertext berbeda` dan `roundtrip`.
> - Simpan: `bukti-03-aesgcm-nonce.png`

---

## FASE 6 — Mode secure (port 8000)

Terminal 1:

```bash
cd "$PROJECT"
bash scripts/serve-secure.sh
```

Skrip memverifikasi `/secure/login` 200 dan `/vuln/test` 404, lalu menahan server. Biarkan terminal ini berjalan.

Terminal 2 — siapkan variabel & fungsi bukti (jalankan sekali, tetap dipakai sampai FASE 12):

```bash
S=http://127.0.0.1:8000          # mode secure
V=http://127.0.0.1:8001          # mode vulnerable
mkdir -p "$HOME/bukti"

token() { grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//'; }

# login <base-url> <email> <password> <cookie-jar>
login() {
  local base="$1" email="$2" pass="$3" jar="$4" t
  t=$(curl -s -c "$jar" "$base/login" | token)
  curl -s -b "$jar" -c "$jar" -o /dev/null \
    -w 'HTTP %{http_code} -> %{redirect_url}\n' \
    --data-urlencode "_token=$t" \
    --data-urlencode "email=$email" \
    --data-urlencode "password=$pass" \
    "$base/login"
}

status() { curl -s -o /dev/null -w '%{http_code}\n' "$@"; }
```

Login sesi bukti:

```bash
login "$S/secure" admin@perpus.test 'Password123!' /tmp/admin.jar    # 302 -> /secure/dashboard
login "$S/secure" fadil@perpus.test 'Rahasia123!'  /tmp/fadil.jar    # 302 -> /secure/dashboard
```

> ### ⏸ STOP — BUKTI #2 (hash password)
> ```bash
> whoami; date
> sqlite3 database/database.sqlite "SELECT email, substr(password,1,29) FROM anggota;"
> ```
> - Yang harus terlihat: tiga nilai berawalan `$2y$` dan berbeda satu sama lain (salted bcrypt), bukan `Password123!`.
> - Simpan: `bukti-02-hash-bcrypt.png`

> ### ⏸ STOP — BUKTI #3 (password < 8 karakter ditolak)
> ```bash
> whoami; date
> T=$(curl -s -c /tmp/reg.jar "$S/secure/register" | token)
> curl -s -L -b /tmp/reg.jar -c /tmp/reg.jar \
>   --data-urlencode "_token=$T" \
>   --data-urlencode 'nama=Uji Pendek' \
>   --data-urlencode 'email=pendek@perpus.test' \
>   --data-urlencode 'no_telepon=08123' \
>   --data-urlencode 'password=pendek' \
>   --data-urlencode 'password_confirmation=pendek' \
>   "$S/secure/register" | grep -o 'The password field must be at least 8 characters.'
> ```
> - Yang harus terlihat: satu baris `The password field must be at least 8 characters.` (akun tidak dibuat).
> - Simpan: `bukti-02-password-pendek-ditolak.png`

> ### ⏸ STOP — BUKTI #4 (nomor telepon terenkripsi + terdekripsi)
> ```bash
> whoami; date
> echo "--- ciphertext di database:"
> sqlite3 database/database.sqlite "SELECT email, substr(no_telepon,1,40) FROM anggota;"
> echo "--- nomor terdekripsi lewat aplikasi (sesi Fadil):"
> curl -s -b /tmp/fadil.jar "$S/secure/profil" | grep -oE '08[0-9]{8,}' | head -1
> ```
> - Yang harus terlihat: kolom DB berupa base64 acak (bukan `08...`), lalu `081200000002` dari halaman profil.
> - Simpan: `bukti-03-telepon-db.png` dan `bukti-03-telepon-profil.png`

> ### ⏸ STOP — bukti tambahan (halaman secure merespons)
> ```bash
> whoami; date
> for p in dashboard buku peminjaman profil anggota; do
>   printf '%-12s ' "$p"; status -b /tmp/admin.jar "$S/secure/$p"
> done
> ```
> - Harapan: kelima halaman `200` (admin), dan tamu diarahkan ke login:
> ```bash
> status "$S/secure/buku"       # 302 -> /secure/login (bukan 500)
> ```
> - Simpan: `bukti-secure-halaman.png`

**Jangan hentikan server secure** — FASE 8 memakainya lagi setelah Nginx.

---

## FASE 7 — Mode vulnerable (port 8001)

Sebelum menyalakan server, buktikan runner tidak mengubah `.env` dan hanya membuka loopback:

> ### ⏸ STOP — bukti runner (`bukti-13-loopback.png`)
> ```bash
> whoami; date
> md5sum .env
> bash scripts/serve-vuln.sh > /tmp/serve-vuln.log 2>&1 &
> PID=$!; sleep 6
> curl -s -o /dev/null -w '/vuln/test => %{http_code}\n' "$V/vuln/test"
> ss -ltnp | grep -E ':(8000|8001)'
> kill "$PID"; wait "$PID" 2>/dev/null
> md5sum .env
> ```
> - Hasil nyata di mesin uji: `/vuln/test => 200`, listener `127.0.0.1:8001` (bukan `0.0.0.0`), dan `md5sum` `.env` **sama** sebelum vs sesudah.
> - Simpan: `bukti-13-loopback.png`

Sekarang nyalakan server vulnerable untuk demo:

```bash
cd "$PROJECT"
bash scripts/serve-vuln.sh
```

Biarkan terminal ini berjalan.

```bash
login "$V/vuln" fadil@perpus.test 'Rahasia123!' /tmp/fadilv.jar   # 302 -> /vuln/dashboard
```

### 7a. SQL Injection login (Syarat 8)

> ### ⏸ STOP — BUKTI tambahan (SQLi login)
> ```bash
> whoami; date
>
> echo "--- VULN: login dengan payload SQLi"
> T=$(curl -s -c /tmp/sqli-v.jar "$V/vuln/login" | token)
> curl -s -b /tmp/sqli-v.jar -c /tmp/sqli-v.jar -o /dev/null \
>   -w 'login   -> HTTP %{http_code} -> %{redirect_url}\n' \
>   --data-urlencode "_token=$T" \
>   --data-urlencode "email=' OR '1'='1' --" \
>   --data-urlencode 'password=x' "$V/vuln/login"
> curl -s -o /dev/null -w 'dashboard -> HTTP %{http_code} -> %{redirect_url}\n' \
>   -b /tmp/sqli-v.jar "$V/vuln/dashboard"
>
> echo "--- SECURE: payload yang sama"
> T=$(curl -s -c /tmp/sqli-s.jar "$S/secure/login" | token)
> curl -s -b /tmp/sqli-s.jar -c /tmp/sqli-s.jar -o /dev/null \
>   -w 'login   -> HTTP %{http_code} -> %{redirect_url}\n' \
>   --data-urlencode "_token=$T" \
>   --data-urlencode "email=' OR '1'='1' --" \
>   --data-urlencode 'password=x' "$S/secure/login"
> curl -s -o /dev/null -w 'dashboard -> HTTP %{http_code} -> %{redirect_url}\n' \
>   -b /tmp/sqli-s.jar "$S/secure/dashboard"
> ```
> - Hasil nyata: VULN `login -> 302 -> /vuln/dashboard` dan `dashboard -> 200` (masuk tanpa kredensial). SECURE `login -> 302 -> /secure/login` dan `dashboard -> 302 -> /secure/login` (tetap tamu, tidak bisa membuka dashboard).
> - Pesan generik saat email valid tapi password salah:
> ```bash
> T=$(curl -s -c /tmp/salah.jar "$S/secure/login" | token)
> curl -s -L -b /tmp/salah.jar -c /tmp/salah.jar \
>   --data-urlencode "_token=$T" --data-urlencode 'email=admin@perpus.test' \
>   --data-urlencode 'password=salah' "$S/secure/login" \
>   | grep -o 'Email atau password salah.'
> ```
> - Simpan: `bukti-08-sqli-login-vuln.png` dan `bukti-08-sqli-login-secure.png`

### 7b. SQL Injection pencarian (Syarat 8)

> ### ⏸ STOP — BUKTI #17 & #18 (pencarian)
> ```bash
> whoami; date
> echo -n "VULN   jumlah buku: "
> curl -s -b /tmp/sqli-v.jar "$V/vuln/buku?q=%27%20OR%20%271%27%3D%271" | grep -c 'BK-00'
> echo -n "SECURE jumlah buku: "
> curl -s -b /tmp/admin.jar "$S/secure/buku?q=%27%20OR%20%271%27%3D%271" | grep -c 'BK-00'
> ```
> - Hasil nyata: `VULN jumlah buku: 5`, `SECURE jumlah buku: 0`.
> - Simpan: `bukti-08-sqli-cari-vuln.png` dan `bukti-08-sqli-cari-secure.png`

### 7c. Stored XSS (Syarat 9)

Buat catatan berisi payload lewat form vulnerable sebagai Fadil:

```bash
T=$(curl -s -b /tmp/fadilv.jar -c /tmp/fadilv.jar "$V/vuln/peminjaman/create" | token)
curl -s -b /tmp/fadilv.jar -c /tmp/fadilv.jar -o /dev/null \
  -w 'simpan -> HTTP %{http_code} -> %{redirect_url}\n' \
  --data-urlencode "_token=$T" \
  --data-urlencode 'buku_id=1' \
  --data-urlencode "catatan=<script>alert('XSS')</script>" \
  "$V/vuln/peminjaman"
```

> ### ⏸ STOP — BUKTI #19 & #20
> ```bash
> whoami; date
> echo -n "VULN   script mentah : "
> curl -s -b /tmp/sqli-v.jar "$V/vuln/peminjaman" | grep -cF "<script>alert('XSS')</script>"
> echo -n "SECURE script mentah : "
> curl -s -b /tmp/admin.jar "$S/secure/peminjaman" | grep -cF "<script>alert('XSS')</script>"
> echo -n "SECURE versi escape  : "
> curl -s -b /tmp/admin.jar "$S/secure/peminjaman" | grep -cF '&lt;script&gt;alert'
> echo "CSP:"
> curl -s -D - -o /dev/null -b /tmp/admin.jar "$S/secure/peminjaman" \
>   | grep -i '^content-security-policy'
> ```
> - Hasil nyata: VULN `1` (payload mentah ikut terkirim), SECURE `0` mentah + `1` versi `&lt;script&gt;`, lalu header `Content-Security-Policy: default-src 'self'; script-src 'self'; ...`.
> - Simpan: `bukti-09-xss-vuln.png`, `bukti-09-xss-secure.png`, `bukti-09-csp.png`

> Catatan: jalankan 7c satu kali setelah `migrate:fresh --seed`. Bila diulang, jumlah baris payload bisa lebih dari 1 — yang penting VULN ≥ 1 dan SECURE mentah = 0.

### 7d. IDOR (Syarat 10)

> ### ⏸ STOP — BUKTI #21 & #22
> ```bash
> whoami; date
> echo -n "VULN   fadil -> /peminjaman/2 : "
> status -b /tmp/fadilv.jar "$V/vuln/peminjaman/2"
> curl -s -b /tmp/fadilv.jar "$V/vuln/peminjaman/2" | grep -o 'Siti Rahma' | head -1
>
> echo -n "SECURE fadil -> /peminjaman/2 : "
> status -b /tmp/fadil.jar "$S/secure/peminjaman/2"
>
> echo -n "SECURE admin -> /peminjaman/2 : "
> status -b /tmp/admin.jar "$S/secure/peminjaman/2"
> ```
> - Hasil nyata: VULN `200` + `Siti Rahma` (data milik orang lain bocor), SECURE `403`, admin `200`.
> - Simpan: `bukti-10-idor-vuln.png`, `bukti-10-idor-secure-403.png`, `bukti-10-idor-admin-200.png`

**Hentikan server vulnerable** (`Ctrl+C` di terminalnya) setelah semua bukti 7a–7d diambil.

---

## FASE 8 — VM: HTTPS Nginx (Syarat 4)

Lanjut hanya jika bukti FASE 6–7 tersimpan. Di VM yang menjadi server:

```bash
cd "$PROJECT"
sudo bash deploy/scripts/setup_ssl.sh "$(hostname -I | awk '{print $1}')"
sudo cp deploy/nginx/perpustakaan.conf /etc/nginx/sites-available/perpustakaan.conf
sudo ln -sf /etc/nginx/sites-available/perpustakaan.conf /etc/nginx/sites-enabled/perpustakaan.conf
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

Set `.env` server: `APP_ENV=production`, `APP_DEBUG=false`, `ENABLE_VULN_ROUTES=false`, `SESSION_SECURE_COOKIE=true`, lalu `sudo php artisan config:clear`.

> ### ⏸ STOP — BUKTI #6 & #7 (HTTPS + redirect)
> ```bash
> whoami; date
> IP=$(hostname -I | awk '{print $1}')
>
> echo "--- sertifikat TLS:"
> echo | openssl s_client -connect "$IP:443" -servername "$IP" 2>/dev/null \
>   | openssl x509 -noout -subject -issuer -dates
>
> echo "--- HTTPS:"
> curl -kI "https://$IP/" | head -4
>
> echo "--- HTTP harus 301 ke HTTPS:"
> curl -sI "http://$IP/" | head -3
> ```
> - Yang harus terlihat: `subject=`/`issuer=`/`notBefore`/`notAfter` sertifikat, respons `HTTP/1.1 200` (atau `HTTP/2 200`) dari HTTPS, dan baris `HTTP/1.1 301` + `Location: https://...` dari HTTP.
> - Simpan: `bukti-04-https-sertifikat.png`, `bukti-04-https-200.png`, `bukti-04-http-301.png`

> ### ⏸ STOP — BUKTI #23 (cookie sesi: HttpOnly + Secure + SameSite)
> ```bash
> whoami; date
> IP=$(hostname -I | awk '{print $1}')
> curl -sk -D - -o /dev/null "https://$IP/secure/login" \
>   | grep -i '^set-cookie:.*session' \
>   | tr ';' '\n' \
>   | grep -Ei 'httponly|samesite|secure' \
>   | sed 's/^ *//'
> ```
> - Yang harus terlihat: tiga baris `httponly`, `secure`, `samesite=lax`.
> - Simpan: `bukti-10-cookie-https.png`

> ### ⏸ STOP — BUKTI #24 (/vuln 404 di VM)
> ```bash
> whoami; date
> IP=$(hostname -I | awk '{print $1}')
> curl -k -o /dev/null -w 'vuln/login   => %{http_code}\n' "https://$IP/vuln/login"
> curl -k -o /dev/null -w 'secure/login => %{http_code}\n' "https://$IP/secure/login"
> ```
> - Yang harus terlihat: `vuln/login => 404`, `secure/login => 200`.
> - Simpan: `bukti-24-vuln-404-di-vm.png`

---

## FASE 9 — Hardening server (Syarat 5)

```bash
cd "$PROJECT"
sudo bash deploy/scripts/hardening_server.sh      # buat snapshot VM dulu
ssh admin_app@"<ip-vm>"                           # uji di terminal kedua
```

> ### ⏸ STOP — BUKTI #8, #9, #10
> Jalankan di sesi `admin_app`:
> ```bash
> whoami; date                                  # admin_app (bukan root)
> sudo ls -l /opt/perpustakaan/.env             # -rw------- appsvc www-data
> sudo sshd -T | grep -Ei 'permitrootlogin|maxauthtries'   # no, 3
> ```
> - Simpan: `bukti-05-whoami.png`, `bukti-05-env-600.png`, `bukti-05-sshd.png`

---

## FASE 10 — Firewall UFW (Syarat 6)

```bash
cd "$PROJECT"
sudo bash deploy/scripts/setup_ufw.sh "<ip-klien>"
sudo ufw status verbose
```

Dari terminal Linux klien (bukan browser): `nmap -Pn -p 22,80,443 <ip-vm>`.

> ### ⏸ STOP — BUKTI #11 & #12
> ```bash
> # di VM
> whoami; date
> sudo ufw status verbose
>
> # di klien
> nmap -Pn -p 22,80,443 "<ip-vm>"
> ```
> - Yang harus terlihat: `Status: active`, 22 dibatasi IP klien, 80 & 443 `ALLOW`; nmap: 22 `open` (dari klien), 80 & 443 `open`, port lain `filtered/closed`.
> - Simpan: `bukti-06-ufw.png`, `bukti-06-nmap.png`

---

## FASE 11 — Backup & uji restore (Syarat 7)

```bash
cd /opt/perpustakaan
sudo sh -c 'openssl rand -base64 48 > /root/backup.pass && chmod 600 /root/backup.pass'
sudo deploy/scripts/backup.sh
sudo ls -l /backup && sudo file /backup/*.enc && sudo cat /backup/daftar_hash.txt
```

> ### ⏸ STOP — BUKTI #13
> ```bash
> whoami; date
> sudo ls -l /backup
> sudo file /backup/*.enc
> sudo cat /backup/daftar_hash.txt
> ```
> - Yang harus terlihat: arsip `.enc`, `file` menyebut `data`/terenkripsi (bukan `gzip compressed`), dan hash SHA-256 tercatat.
> - Simpan: `bukti-07-arsip.png`

Uji restore:

```bash
DB=/opt/perpustakaan/database/database.sqlite
sudo -u appsvc sqlite3 "$DB" "SELECT COUNT(*) FROM peminjaman;"     # catat: 2
sudo -u appsvc sqlite3 "$DB" "DELETE FROM peminjaman WHERE id=2;"
sudo deploy/scripts/restore.sh
sudo -u appsvc sqlite3 "$DB" "SELECT COUNT(*) FROM peminjaman;"     # harus 2 lagi
```

> ### ⏸ STOP — BUKTI #14, #15, #16
> ```bash
> whoami; date
> DB=/opt/perpustakaan/database/database.sqlite
> echo -n "sebelum : "; sudo -u appsvc sqlite3 "$DB" "SELECT COUNT(*) FROM peminjaman;"
> sudo -u appsvc sqlite3 "$DB" "DELETE FROM peminjaman WHERE id=2;"
> echo -n "dirusak : "; sudo -u appsvc sqlite3 "$DB" "SELECT COUNT(*) FROM peminjaman;"
> sudo deploy/scripts/restore.sh
> echo -n "sesudah : "; sudo -u appsvc sqlite3 "$DB" "SELECT COUNT(*) FROM peminjaman;"
> ```
> - Hasil nyata: `sebelum : 2`, `dirusak : 1`, output restore menyebut durasi, `sesudah : 2`.
> - Simpan: `bukti-07-sebelum.png`, `bukti-07-dirusak.png`, `bukti-07-setelah.png`

---

## FASE 12 — Setelah semua bukti

```bash
cd "$PROJECT"
git log --oneline | wc -l                     # ≥ 10
git ls-files | grep -E "\.env$|\.pem$|\.key$|\.sqlite$|\.enc$" || echo "AMAN"
php artisan test
```

> ### ⏸ STOP — BUKTI #26
> ```bash
> whoami; date
> git log --oneline | wc -l
> git ls-files | grep -E "\.env$|\.pem$|\.key$|\.sqlite$|\.enc$" || echo "AMAN"
> ```
> - Yang harus terlihat: jumlah commit ≥ 10 dan `AMAN` (tidak ada file rahasia ter-track).
> - Simpan: `bukti-26-git-log.png`

Lalu susun PDF + rekam video mengikuti `docs/CHECKLIST_LAPORAN_DAN_VIDEO.md`.

---

## Catatan penting

| Topik | Catatan |
| :-- | :-- |
| Login gagal di localhost HTTP | `SESSION_SECURE_COOKIE` masih `true` → set `false`, `php artisan config:clear` |
| `/vuln/*` 404 | normal jika `ENABLE_VULN_ROUTES=false` atau akses bukan dari loopback |
| Butuh browser untuk `/vuln` | middleware menolak non-loopback. SSH tunnel: `ssh -L 8001:127.0.0.1:8001 user@vm`, buka `http://127.0.0.1:8001` di mesin itu |
| Semua bukti via curl | `-b jar` = kirim cookie sesi, `-c jar` = simpan cookie; jar dibuat oleh fungsi `login` |
| `grep -c` mencetak `0` | exit code 1 itu normal, bukan error skrip |
| Port bentrok | `ss -ltnp \| grep -E ':(8000\|8001)'`, hentikan pid lama |
| Seeder gagal karena kunci | `DATA_ENCRYPTION_KEY` belum diisi 64 hex |
| `.env` berubah setelah runner | seharusnya tidak; bandingkan `md5sum .env` sebelum/sesudah |
| Deploy ulang | `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `config:cache` |
