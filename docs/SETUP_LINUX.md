# Setup Project di Linux (Langkah demi Langkah)

Panduan menjalankan project **dari nol di VM Ubuntu/Debian**, lengkap dengan perintah tiap langkah. Dokumen ini **berhenti di setiap titik yang butuh screenshot**: jangan lanjut sebelum bukti tersimpan.

> **Tentang runner mode vulnerable:** script Windows `scripts/serve-vuln.bat` dibuat oleh **TICKET-13** (`docs/prd/tickets/TICKET-13_Vulnerable_Mode_Runner_Script.md`). Versi Linux `scripts/serve-vuln.sh` juga berasal dari ticket yang sama; di dokumen ini script tersebut dipakai apa adanya tanpa diubah.

---

## Aturan pakai dokumen

1. Jalankan blok perintah berurutan. Jangan lompat.
2. Setiap kali menemukan blok **⏸ STOP — SCREENSHOT**, hentikan pekerjaan, ambil screenshot, simpan dengan nama yang disarankan, baru lanjut.
3. Sebelum setiap screenshot, jalankan `whoami; date` di terminal yang sama agar bukti menunjukkan siapa & kapan.
4. Jangan pernah menampilkan nilai `APP_KEY`/`DATA_ENCRYPTION_KEY`/`backup.pass` di screenshot.
5. Daftar bukti lengkap: `docs/CHECKLIST_LAPORAN_DAN_VIDEO.md`.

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

Sekalian bukti hash & enkripsi (dipakai di FASE 6):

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

> ### ⏸ STOP — SCREENSHOT #25
> **Ambil sekarang, jangan lanjut sebelum file tersimpan.**
> - Perintah: `whoami; date` lalu `php artisan test`
> - Yang harus terlihat: baris `Tests: ... passed` dan tidak ada `FAIL`.
> - Simpan: `bukti-25-phpunit-hijau.png`
>
> Lanjut hanya setelah screenshot di atas tersimpan.

---

## FASE 6 — Demo lokal mode secure (port 8000)

Terminal 1:

```bash
cd "$PROJECT"
bash scripts/serve-secure.sh
```

Skrip memverifikasi `/secure/login` 200 dan `/vuln/test` 404, lalu menahan server. Biarkan terminal ini berjalan.

Buka <http://127.0.0.1:8000/secure/login>, login `admin@perpus.test` / `Password123!`.

> ### ⏸ STOP — SCREENSHOT #2
> **Bukti Syarat 2 (hash + salt).**
> - Terminal: `sqlite3 database/database.sqlite "SELECT email, substr(password,1,29) FROM anggota;"`
> - Yang harus terlihat: `$2y$` untuk ketiga akun (bukan password asli).
> - Simpan: `bukti-02-hash-bcrypt.png`
>
> Lanjut hanya setelah tersimpan.

> ### ⏸ STOP — SCREENSHOT #3
> **Bukti Syarat 2 (password < 8 ditolak).**
> - Buka `/secure/register`, isi password `pendek`, submit.
> - Yang harus terlihat: pesan validasi password di form.
> - Simpan: `bukti-02-password-pendek-ditolak.png`

> ### ⏸ STOP — SCREENSHOT #4
> **Bukti Syarat 3 (nomor telepon terenkripsi + terdekripsi).**
> - Terminal: `sqlite3 database/database.sqlite "SELECT email, substr(no_telepon,1,40) FROM anggota;"`
> - Browser: login Fadil `fadil@perpus.test` / `Rahasia123!`, buka `/secure/profil`.
> - Yang harus terlihat: DB base64 acak, sedangkan profil menampilkan `081200000002`.
> - Simpan: `bukti-03-telepon-db.png` dan `bukti-03-telepon-profil.png`

> ### ⏸ STOP — SCREENSHOT #23
> **Bukti cookie sesi (lokal HTTP).**
> - DevTools → Application → Cookies → `127.0.0.1:8000`.
> - Yang harus terlihat: `HttpOnly` ✓, `SameSite=Lax`. (`Secure` baru aktif di HTTPS, FASE 8.)
> - Simpan: `bukti-10-cookie-lokal.png`

> ### ⏸ STOP — SCREENSHOT halaman secure
> Ambil tampilan `/secure/buku`, `/secure/peminjaman`, `/secure/profil`, `/secure/anggota` (login admin) untuk lampiran laporan.
> Simpan: `bukti-secure-buku.png`, `bukti-secure-peminjaman.png`, dst.

**Hentikan terminal server secure** (`Ctrl+C`) hanya jika port 8000 dibutuhkan; tidak wajib — skrip vulnerable memakai 8001.

---

## FASE 7 — Demo lokal mode vulnerable (port 8001)

Terminal 2:

```bash
cd "$PROJECT"
bash scripts/serve-vuln.sh
```

Skrip mengunci `127.0.0.1:8001`, memaksa `ENABLE_VULN_ROUTES=true` hanya untuk proses itu, dan memverifikasi `/vuln/test` 200. `.env` tidak berubah.

Buka <http://127.0.0.1:8001/vuln/login>.

### 7a. SQL Injection login (Syarat 8)

> ### ⏸ STOP — SCREENSHOT #17 & #18 (login)
> **Before (vuln).**
> - Login dengan email `' OR '1'='1' --` dan password apa saja.
> - Yang harus terlihat: berhasil masuk (dashboard/peminjaman), bukan pesan error.
> - Simpan: `bukti-08-sqli-login-vuln.png`
>
> **After (secure).** Ulangi di `http://127.0.0.1:8000/secure/login` dengan payload sama.
> - Yang harus terlihat: kembali ke form dengan pesan "Email atau password salah."
> - Simpan: `bukti-08-sqli-login-secure.png`

### 7b. SQL Injection pencarian (Syarat 8)

> ### ⏸ STOP — SCREENSHOT #17 & #18 (pencarian)
> - `http://127.0.0.1:8001/vuln/buku?q=%27%20OR%20%271%27%3D%271` → semua buku tampil (BK-001…BK-005).
> - `http://127.0.0.1:8000/secure/buku?q=%27%20OR%20%271%27%3D%271` → tabel kosong.
> - Simpan: `bukti-08-sqli-cari-vuln.png` dan `bukti-08-sqli-cari-secure.png`

### 7c. Stored XSS (Syarat 9)

Langkah:

1. Login `fadil@perpus.test` di `/vuln`, buka **Pinjam Buku**, isi catatan tepat:
   ```
   <script>alert('XSS')</script>
   ```
   Simpan.
2. Login admin (`admin@perpus.test`) di `/vuln`, buka `/vuln/peminjaman`.

> ### ⏸ STOP — SCREENSHOT #19 & #20
> - Yang harus terlihat: dialog `alert` bertuliskan `XSS` muncul saat halaman dibuka.
> - Simpan: `bukti-09-xss-vuln.png`
>
> **After (secure).** Login admin di `/secure`, buat peminjaman dengan catatan yang sama (atau salin data), buka `/secure/peminjaman`.
> - Yang harus terlihat: teks `<script>alert('XSS')</script>` tampil sebagai teks biasa; tidak ada alert.
> - DevTools → Network → response `/secure/peminjaman` → header `Content-Security-Policy: script-src 'self'`.
> - Simpan: `bukti-09-xss-secure.png` dan `bukti-09-csp.png`

### 7d. IDOR (Syarat 10)

Login `fadil@perpus.test` (anggota id 2).

> ### ⏸ STOP — SCREENSHOT #21 & #22
> - Buka `http://127.0.0.1:8001/vuln/peminjaman/2` (milik Siti).
> - Yang harus terlihat: detail peminjaman + nama "Siti Rahma" + nomor telepon.
> - Simpan: `bukti-10-idor-vuln.png`
>
> **After (secure).** Buka `http://127.0.0.1:8000/secure/peminjaman/2`.
> - Yang harus terlihat: **403 Forbidden**.
> - Simpan: `bukti-10-idor-secure-403.png`
>
> **Admin.** Login `admin@perpus.test`, buka `/secure/peminjaman/2` → 200.
> - Simpan: `bukti-10-idor-admin-200.png`

> ### ⏸ STOP — SCREENSHOT runner (tanpa nomor checklist)
> **Runner aman.**
> - `ss -ltnp | grep -E ':(8000|8001)'` → hanya `127.0.0.1`.
> - `grep '^ENABLE_VULN_ROUTES' .env` → tetap nilai awal (script tidak mengubah `.env`).
> - Simpan: `bukti-13-loopback.png` (bukti tambahan runner, bukan nomor checklist)

**Hentikan server vulnerable** (`Ctrl+C`) setelah semua bukti 7a–7d diambil.

---

## FASE 8 — VM: HTTPS Nginx (Syarat 4)

Lanjut hanya jika poin di atas sudah tersimpan. Di VM yang menjadi server:

```bash
cd "$PROJECT"
sudo bash deploy/scripts/setup_ssl.sh "$(hostname -I | awk '{print $1}')"
sudo cp deploy/nginx/perpustakaan.conf /etc/nginx/sites-available/perpustakaan.conf
sudo ln -sf /etc/nginx/sites-available/perpustakaan.conf /etc/nginx/sites-enabled/perpustakaan.conf
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

Set `.env` server: `APP_ENV=production`, `APP_DEBUG=false`, `ENABLE_VULN_ROUTES=false`, `SESSION_SECURE_COOKIE=true`, lalu `sudo php artisan config:clear`.

```bash
curl -kI "https://$(hostname -I | awk '{print $1}')/" | head -5
curl -k -o /dev/null -w '%{http_code}\n' "https://$(hostname -I | awk '{print $1}')/vuln/login"   # 404
```

> ### ⏸ STOP — SCREENSHOT #6 & #7
> - Browser buka `https://<ip-vm>/` → ikon gembok / detail sertifikat.
> - `curl -kI http://<ip-vm>/` → `301` ke HTTPS.
> - Simpan: `bukti-04-https-browser.png`, `bukti-04-http-301.png`, `bukti-04-sertifikat.png`

> ### ⏸ STOP — SCREENSHOT #24
> - `curl -k -o /dev/null -w '%{http_code}' https://<ip-vm>/vuln/login` → `404`.
> - `curl -k -o /dev/null -w '%{http_code}' https://<ip-vm>/secure/login` → `200`.
> - Simpan: `bukti-24-vuln-404-di-vm.png`

---

## FASE 9 — Hardening server (Syarat 5)

```bash
cd "$PROJECT"
sudo bash deploy/scripts/hardening_server.sh      # buat snapshot VM dulu
ssh admin_app@<ip-vm>                             # uji di terminal kedua
```

> ### ⏸ STOP — SCREENSHOT #8, #9, #10
> - `whoami; date` → `admin_app` (bukan root).
> - `ls -l /opt/perpustakaan/.env` → `-rw------- appsvc www-data`.
> - `sudo sshd -T | grep -Ei 'permitrootlogin|maxauthtries'` → `no` dan `3`.
> - Simpan: `bukti-05-whoami.png`, `bukti-05-env-600.png`, `bukti-05-sshd.png`

---

## FASE 10 — Firewall UFW (Syarat 6)

```bash
cd "$PROJECT"
sudo bash deploy/scripts/setup_ufw.sh <ip-klien>
sudo ufw status verbose
```

Dari mesin klien: `nmap -Pn -p 22,80,443 <ip-vm>`.

> ### ⏸ STOP — SCREENSHOT #11 & #12
> - `ufw status verbose` di VM.
> - Output `nmap` dari klien (22 hanya dari IP klien, 80 & 443 open).
> - Simpan: `bukti-06-ufw.png`, `bukti-06-nmap.png`

---

## FASE 11 — Backup & uji restore (Syarat 7)

```bash
cd /opt/perpustakaan
sudo sh -c 'openssl rand -base64 48 > /root/backup.pass && chmod 600 /root/backup.pass'
sudo deploy/scripts/backup.sh
sudo ls -l /backup && sudo file /backup/*.enc
```

> ### ⏸ STOP — SCREENSHOT #13
> - Arsip `.enc` ada, `file` menyebut data terenkripsi (bukan gzip), `daftar_hash.txt` terisi.
> - Simpan: `bukti-07-arsip.png`

Uji restore:

```bash
DB=/opt/perpustakaan/database/database.sqlite
sudo -u appsvc sqlite3 "$DB" "SELECT COUNT(*) FROM peminjaman;"     # catat: 2
sudo -u appsvc sqlite3 "$DB" "DELETE FROM peminjaman WHERE id=2;"
sudo deploy/scripts/restore.sh
sudo -u appsvc sqlite3 "$DB" "SELECT COUNT(*) FROM peminjaman;"     # harus 2 lagi
```

> ### ⏸ STOP — SCREENSHOT #14, #15, #16
> - Sebelum: jumlah 2. Sesudah dihapus: 1. Setelah restore: 2 + durasi di output skrip.
> - Simpan: `bukti-07-sebelum.png`, `bukti-07-dirusak.png`, `bukti-07-setelah.png`

---

## FASE 12 — Setelah semua screenshot

Baru lanjut ke:

```bash
cd "$PROJECT"
git log --oneline | wc -l                     # ≥ 10
git ls-files | grep -E "\.env$|\.pem$|\.key$|\.sqlite$|\.enc$" || echo "AMAN"
php artisan test
```

Lalu susun PDF + rekam video mengikuti `docs/CHECKLIST_LAPORAN_DAN_VIDEO.md`.

> ### ⏸ STOP — SCREENSHOT #26
> - `git log --oneline` → minimal 10 commit, tidak ada remote pihak lain.
> - Simpan: `bukti-26-git-log.png`

---

## Catatan penting

| Topik | Catatan |
| :-- | :-- |
| Login gagal di localhost HTTP | `SESSION_SECURE_COOKIE` masih `true` → set `false`, `php artisan config:clear` |
| `/vuln/*` 404 | normal jika `ENABLE_VULN_ROUTES=false` atau akses bukan dari loopback |
| Akses `/vuln` dari browser Windows ke VM | middleware menolak non-loopback. Pakai SSH tunnel: `ssh -L 8001:127.0.0.1:8001 user@vm`, lalu buka `http://127.0.0.1:8001` di Windows |
| Port bentrok | `ss -ltnp \| grep -E '8000\|8001'`, hentikan pid lama |
| Seeder gagal karena kunci | `DATA_ENCRYPTION_KEY` belum diisi 64 hex |
| `.env` berubah setelah runner | seharusnya tidak; bandingkan `md5sum .env` sebelum/sesudah |
| Deploy ulang | `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `config:cache` |
