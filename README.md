# Perpustakaan Mini — Dual Mode (Vulnerable vs Secure)

Tugas Keamanan Sistem Komputer: satu aplikasi Laravel 12 + SQLite yang memuat **dua versi sekaligus** — `/vuln/*` yang sengaja rentan dan `/secure/*` yang menerapkan kontrol keamanan. Semua data fiktif.

> **Peringatan:** versi `/vuln/*` mengandung celah SQL Injection, XSS, IDOR, password plaintext, dan sesi lemah. Hanya boleh dijalankan di localhost/VM milik sendiri. Jangan pernah dideploy ke internet publik.

---

## 1. Fitur

- Login, registrasi, logout (dua mode).
- CRUD buku + pencarian judul/penulis (dua mode).
- Peminjaman buku: daftar, form pinjam, detail, kembalikan, hapus.
- Profil anggota dan daftar anggota (admin).
- Bukti serangan otomatis lewat Feature Test (SQLi, XSS, IDOR).
- Enkripsi AES-256-GCM untuk nomor telepon di mode secure.
- Konfigurasi deploy VM: Nginx HTTPS, hardening, UFW, backup terenkripsi + restore.

---

## 2. Kebutuhan

- PHP **8.2+** (diuji pada 8.3) dengan ekstensi `openssl`, `pdo_sqlite`, `mbstring`, `xml`, `curl`.
- Composer 2.
- SQLite 3 (biasanya sudah termasuk PHP).
- Node.js tidak wajib — aset memakai CSS inline dan satu file JS biasa.

---

## 3. Setup dari nol

```bash
git clone <url-repo-lokal-anda> perpustakaan
cd perpustakaan

composer install
cp .env.example .env

# 1) Kunci aplikasi
php artisan key:generate

# 2) Kunci enkripsi data (64 karakter hex). Tempel hasilnya ke DATA_ENCRYPTION_KEY di .env
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'

# 3) Database + akun uji
php artisan migrate:fresh --seed

# 4) Jalankan
php artisan serve
```

Buka <http://127.0.0.1:8000>.

### Penting untuk localhost (HTTP)

`.env.example` menyetel `SESSION_SECURE_COOKIE=true` untuk server HTTPS. Di localhost tanpa TLS, cookie tidak akan dikirim dan login akan gagal. Set sementara:

```env
SESSION_SECURE_COOKIE=false
```

Di VM dengan HTTPS, kembalikan ke `true`.

### Mengaktifkan mode vulnerable

```env
ENABLE_VULN_ROUTES=true
```

Middleware `vuln.only` hanya mengizinkan akses dari `127.0.0.1`/`::1` (atau environment `testing`); selain itu `404`. Jika `false`, seluruh `/vuln/*` juga `404`.

---

## 4. Akun uji (fiktif)

| Email | Password | Role | ID | Peran uji |
| :-- | :-- | :-- | :-- | :-- |
| `admin@perpus.test` | `fadil12345678` | admin | 1 | CRUD semua, lihat semua peminjaman |
| `fadil@perpus.test` | `fadil12345678` | anggota | 2 | penyerang (SQLi/XSS/IDOR) |
| `siti@perpus.test` | `fadil12345678` | anggota | 3 | pemilik data target |

Peminjaman: `#1` milik Fadil, `#2` milik Siti.

---

## 5. Perbandingan `/vuln` vs `/secure`

Tampilan kedua mode **identik** (layout, CSS, struktur HTML). Perbedaan hanya pada perilaku keamanan dan banner mode.

| Aspek | `/vuln/*` | `/secure/*` |
| :-- | :-- | :-- |
| Password | Plaintext di database | `Hash::make()` bcrypt + salt unik |
| Login | String SQL digabung langsung → SQLi bypass | `Auth::attempt()` + validasi email |
| Pencarian buku | `LIKE '%$q%'` interpolasi → bocor semua data | Eloquent binding, input diperlakukan literal |
| Output catatan | `{!! !!}` mentah → XSS tersimpan | `{{ }}` auto-escape + CSP |
| Detail peminjaman | Tanpa cek pemilik → IDOR | `PeminjamanPolicy` → `403` |
| Nomor telepon | Plaintext | AES-256-GCM (`AesGcmService`), nonce 12 byte |
| Sesi | Tanpa regenerasi, bisa fixation | `session()->regenerate()`, cookie `HttpOnly` + `SameSite=Lax` (+ `Secure` di HTTPS) |
| Akses admin | Sebagian aksi tanpa cek role | Middleware `admin` → `403` |
| Header HTTP | Tanpa CSP | CSP `script-src 'self'`, `X-Frame-Options: DENY`, `nosniff` |
| Akses jaringan | Hanya localhost, `ENABLE_VULN_ROUTES=true` | Normal |

---

## 6. Bukti serangan (otomatis)

```bash
php artisan test
```

| Test | Isi |
| :-- | :-- |
| `VulnExploitTest` | SQLi login & pencarian, XSS mentah, IDOR bocor |
| `SecureAuthTest` | registrasi aman, hash bcrypt, logout bersih |
| `AesGcmTest` | roundtrip, nonce acak, tamper ditolak, 403 non-admin |
| `SecureCrudTest` | CRUD aman, pencarian anti-SQLi, `anggota_id` dari sesi |
| `SecurityHeadersTest` | CSP + header, escape XSS, audit `{!!` |
| `SecureIdorTest` | 403 lintas akun, flag cookie |
| `SecurityVerificationTest` | Syarat 2, 3, 8, 9, 10 + paritas view 1:1 |

Contoh manual:

```bash
# SQLi login (vuln) — masuk sebagai user pertama
curl -s -c /tmp/j -b /tmp/j http://127.0.0.1:8000/vuln/login > /tmp/l.html
TOKEN=$(grep -o 'name="_token" value="[^"]*"' /tmp/l.html | head -1 | sed 's/.*value="//;s/"//')
curl -s -b /tmp/j -c /tmp/j -o /dev/null -w '%{http_code} %{redirect_url}\n' \
  --data-urlencode "_token=$TOKEN" --data-urlencode "email=' OR '1'='1' --" \
  --data-urlencode 'password=x' http://127.0.0.1:8000/vuln/login
```

---

## 7. Struktur singkat

```
app/Http/Controllers/Vuln/     # sengaja rentan
app/Http/Controllers/Secure/   # aman
app/Http/Middleware/           # vuln.only, vuln.session, admin, secure.headers
app/Models/                    # Anggota, Buku, Peminjaman
app/Policies/                  # PeminjamanPolicy (anti-IDOR)
app/Services/AesGcmService.php # AES-256-GCM
config/security.php            # enable_vuln_routes, data_encryption_key
resources/views/{vuln,secure}/ # UI identik per halaman
deploy/                        # nginx, hardening, UFW, backup
docs/                          # PRD, ticket, tabel risiko, checklist laporan
tests/Feature/                 # bukti before vs after
```

---

## 8. Dokumen terkait

- `docs/SYARAT_01_TABEL_RISIKO.md` — tabel risiko 5 aset (CIA) + pemetaan Syarat 2–10.
- `docs/SETUP_LINUX.md` — setup dari nol di VM Linux, dengan titik henti screenshot.
- `docs/CHECKLIST_LAPORAN_DAN_VIDEO.md` — bukti screenshot, rundown video 5 menit.
- `deploy/INFRASTRUCTURE_GUIDE.md` — HTTPS, hardening, UFW di VM Ubuntu.
- `deploy/BACKUP_RESTORE_GUIDE.md` — backup terenkripsi, cron, uji restore.
- `docs/prd/` — PRD, aturan agen, tracker ticket.

---

## 9. Keamanan repository

Yang **tidak boleh** masuk Git: `.env`, `*.key`, `*.pem`, `*.enc`, `backup.pass`, `database/database.sqlite`. Cek dengan:

```bash
git ls-files | grep -E "\.env$|\.pem$|\.key$|\.sqlite$|\.enc$" || echo "AMAN"
```
