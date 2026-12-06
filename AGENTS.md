# AGENTS.md — Perpustakaan Mini Dual-Mode (NIM 61)

Aturan kerja untuk AI coding agent. **Wajib dibaca sebelum menyentuh kode.**
Sumber kebenaran lengkap: `docs/prd/01_PRD_Perpustakaan_Laravel_DualMode.md` (PRD) dan `docs/prd/02_AI_AGENT_INSTRUCTIONS.md` (rules). Jika konflik, PRD menang.

## 1. Ringkasan Project

Satu aplikasi Laravel 12 (PHP 8.2+) + SQLite yang berisi **dua versi sekaligus**:

| Mode | Prefix | Controller | Views | Tujuan |
| :--- | :--- | :--- | :--- | :--- |
| Vulnerable | `/vuln/*` | `App\Http\Controllers\Vuln\*` | `resources/views/vuln/*` | Demonstrasi celah SQLi, XSS, IDOR, plaintext, sesi lemah |
| Secure | `/secure/*` | `App\Http\Controllers\Secure\*` | `resources/views/secure/*` | Implementasi aman Syarat 2–10 |

Database tunggal: `database/database.sqlite` (jangan pernah ganti driver).

## 2. Struktur Direktori Target

```
docs/prd/                        # PRD, aturan, tracker, tickets/
app/Http/Controllers/Vuln/       # kode sengaja rentan
app/Http/Controllers/Secure/     # kode aman
app/Http/Middleware/             # EnsureVulnModeEnabled, SecurityHeaders
app/Models/                      # Anggota, Buku, Peminjaman
app/Policies/                    # PeminjamanPolicy (anti-IDOR)
app/Services/AesGcmService.php   # AES-256-GCM
config/security.php              # enable_vuln_routes, data_encryption_key
database/migrations/ seeders/
resources/views/{vuln,secure,layouts}/
routes/web.php                   # route /vuln/* dan /secure/*
scripts/                         # backup.sh, restore.sh, exploit check
tests/Feature/                   # bukti before vs after
```

## 3. Aturan Keras (Non-Negotiable)

### Arsitektur
- Pisahkan total logika vuln dan secure. Jangan pernah melemahkan `/secure` demi kompatibilitas `/vuln`.
- Route `/vuln/*` dilindungi middleware `vuln.only` (`EnsureVulnModeEnabled`): aktif hanya jika `config('security.enable_vuln_routes') === true` **dan** IP `127.0.0.1`/`::1` (atau env `testing`). Jika gagal → `abort(404)`, bukan 403.
- Satu route/logika = satu mode. Jangan buat controller bersama untuk keduanya.

### Kriptografi (paling sering salah — baca ulang)
- **Password (Syarat 2):** `Hash::make()` / `Hash::check()` / `Auth::attempt()` (bcrypt/argon2id). **Dilarang** `md5`, `sha1`, `hash('sha256', ...)`. Password minimal 8 karakter.
- **No. telepon (Syarat 3):** **Jangan** pakai `Crypt::encryptString()` (Laravel default AES-256-CBC). Buat `App\Services\AesGcmService` dengan `openssl_encrypt` cipher `aes-256-gcm`, key 256-bit dari `env('DATA_ENCRYPTION_KEY')`, nonce acak `random_bytes(12)` per enkripsi. Format simpan: `base64(nonce || tag || ciphertext)`. Dekripsi hanya untuk pemilik data atau admin.

### Kerahasiaan
- Jangan pernah menulis nilai key asli, password produksi, atau isi `.env` ke kode/dokumen yang di-commit.
- `.env.example` hanya berisi placeholder (`DATA_ENCRYPTION_KEY=`).
- `.gitignore` wajib memuat: `.env`, `*.pem`, `*.key`, `*.enc`, `backup.pass`, `database/database.sqlite`.

### Keamanan sisi secure (Syarat 8–10)
- Query: Eloquent / query builder / prepared statement (`?` binding). Tanpa string interpolation SQL.
- XSS: render dengan `{{ }}` (auto-escape), tambah header CSP dasar.
- IDOR: cek kepemilikan server-side (`PeminjamanPolicy` atau `anggota_id === Auth::id() || role === 'admin'`) → `403` jika gagal.
- Sesi: `SESSION_HTTP_ONLY=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`. Logout: `Auth::logout()` + `session()->invalidate()` + `session()->regenerateToken()`.

### Batas eksploitasi
- Semua uji serangan (SQLi payload, `<script>alert('XSS')</script>`, IDOR, `nmap`) **hanya** di localhost/VM sendiri.
- `/vuln/*` tidak boleh terekspos ke internet publik.
- Jalankan mode vulnerable lewat `scripts/serve-vuln.sh` (TICKET-13), bukan dengan membuka host `0.0.0.0`.

### Paritas Desain (wajib)
- Halaman `/vuln/*` dan `/secure/*` harus **tampil identik**: satu layout `layouts/app.blade.php`, satu blok CSS, struktur HTML/label/kelas CSS 1:1.
- Beda hanya: banner mode, data hasil query/otorisasi, dan perilaku keamanan (raw output vs escape, binding vs konkatenasi, 403, header HTTP).

### Git & remote
- **Jangan pernah** `git push`, `git remote add`, atau mengakses repository milik orang lain.
- Git hanya lokal. Jangan commit secret, key, `.env`, atau database.

## 4. Aturan Data & Skema

Tabel: `anggota` (User model, kolom `role`), `buku`, `peminjaman`.

Akun seeder fiktif — nilai **wajib persis**:

| Email | Role | Password | Peran uji |
| :--- | :--- | :--- | :--- |
| `admin@perpus.test` | admin | `fadil12345678` | CRUD semua |
| `fadil@perpus.test` | anggota | `fadil12345678` | penyerang/IDOR |
| `siti@perpus.test` | anggota | `fadil12345678` | pemilik data target |

Target uji tetap: SQLi di pencarian judul (`/buku`) & login; XSS di `peminjaman.catatan`; IDOR di `/peminjaman/{id}`; enkripsi di `anggota.no_telepon`.

Gunakan migration + seeder. Jangan commit file database.

## 5. Alur Kerja Ticket

1. Baca ticket aktif di `docs/prd/tickets/` **dan** ticket yang jadi dependensinya.
2. Kerjakan **satu ticket saja**. Jangan lompat ke ticket berikutnya sebelum kriteria penerimaan terpenuhi.
3. Ikuti daftar "Ruang Lingkup & File" di ticket; jangan menambah file di luar kebutuhan.
4. UI minimalis (inline CSS / PicoCSS / Bootstrap). Prioritas: kejelasan alur keamanan, bukan estetika.
5. Verifikasi dengan langkah di ticket (`php artisan route:list`, `php artisan test`, browser). Untuk celah keamanan, tunjukkan bukti before vs after.
6. Akhiri dengan: ringkasan file berubah, perintah uji, dan saran `git commit` deskriptif dari ticket.
7. Update `docs/prd/TICKET_TRACKER.md` (`[ ]` → `[x]`) setelah verifikasi dan commit.

Urutan ticket: 01 setup → 02 migrasi/seeder → 03 vuln → 04 auth secure → 05 AES-GCM → 06 CRUD anti-SQLi → 07 anti-XSS/CSP → 08 anti-IDOR/sesi → 09 tests → 10 infra (HTTPS/UFW) → 11 backup → 12 laporan. Ticket 10–11 boleh dikerjakan paralel di minggu 2, tidak memblokir 06–09.

## 6. Perintah Standar

```bash
php artisan migrate:fresh --seed
php artisan serve
php artisan route:list
php artisan test
git add -A && git commit -m "<type>: <ringkasan>"
```

Commit minimal 10, satu ticket ≥ satu commit, format Conventional Commits (`chore:`, `feat:`, `fix:`, `test:`, `docs:`, `security:`).

## 7. Definition of Done

- [ ] Kode hanya di mode yang benar (vuln tidak diimpor secure, dan sebaliknya).
- [ ] Syarat keamanan yang disentuh ticket terpenuhi dan bisa dibuktikan (screenshot/tes).
- [ ] Tidak ada secret, key, atau `.env` yang ikut ter-commit.
- [ ] `php artisan test` hijau (setelah ticket 09 ada).
- [ ] Kriteria penerimaan ticket tercentang semua.
- [ ] `docs/prd/TICKET_TRACKER.md` diperbarui dan commit dibuat.
