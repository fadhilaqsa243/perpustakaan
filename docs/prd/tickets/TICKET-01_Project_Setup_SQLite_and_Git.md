# TICKET-01: Project Setup Laravel, SQLite, Env, & Dual-Mode Guard

- **Dependensi:** Tidak ada (Ticket pertama)
- **Syarat Terkait:** Lingkungan Kerja & Aturan Wajib (Versi rentan hanya di localhost)
- **Saran Commit Message:** `chore: setup laravel sqlite, gitignore, and dual-mode vuln guard`

## 1. Tujuan
Menyiapkan fondasi project Laravel dengan database SQLite, konfigurasi `.gitignore` yang aman, variabel environment khusus, serta middleware pelindung agar route `/vuln/*` hanya dapat diakses di `localhost` ketika diaktifkan.

## 2. Ruang Lingkup & File yang Dibuat/Diubah
- `.gitignore` (perketat untuk keamanan)
- `.env.example` & `.env`
- `config/security.php` (konfigurasi `enable_vuln_routes` dan `data_encryption_key`)
- `app/Http/Middleware/EnsureVulnModeEnabled.php`
- `bootstrap/app.php` (registrasi alias middleware `vuln.only`)
- `routes/web.php` (halaman landing `/` untuk memilih mode)
- `resources/views/welcome_mode.blade.php` & `resources/views/layouts/app.blade.php`

## 3. Spesifikasi Teknis
1. Pastikan koneksi database default menggunakan `DB_CONNECTION=sqlite` dan file `database/database.sqlite` ada.
2. Tambahkan ke `.env.example`:
   ```env
   ENABLE_VULN_ROUTES=true
   DATA_ENCRYPTION_KEY=
   ```
3. Tambahkan ke `.gitignore`:
   ```gitignore
   .env
   *.pem
   *.key
   *.enc
   backup.pass
   database/database.sqlite
   ```
4. Buat middleware `EnsureVulnModeEnabled`:
   - Cek `config('security.enable_vuln_routes') === true`.
   - Cek `$request->ip()` termasuk `['127.0.0.1', '::1']` (atau environment `testing` saat menjalankan PHPUnit).
   - Jika tidak memenuhi, kembalikan `abort(404)`.
5. Buat layout HTML minimalis (`layouts/app.blade.php`) dengan navigasi jelas yang menunjukkan banner indikator mode aktif (**MODE VULNERABLE - LOCALHOST ONLY** berwarna merah vs **MODE SECURE** berwarna hijau).
6. Buat halaman `/` (`welcome_mode.blade.php`) yang menyediakan tautan menuju `/vuln/login` (jika aktif) dan `/secure/login`.

## 4. Kriteria Penerimaan (Acceptance Criteria)
- [ ] `php artisan serve` berjalan tanpa error.
- [ ] Halaman `/` tampil bersih dengan tombol menuju mode Vulnerable dan Secure.
- [ ] Jika `ENABLE_VULN_ROUTES=false`, akses ke `/vuln/test` menghasilkan HTTP 404.
- [ ] `.gitignore` memuat `.env`, `*.pem`, `*.key`, dan `*.enc`.

## 5. Langkah Verifikasi
```bash
php artisan about
php artisan route:list
```

## 6. Prompt Siap Pakai untuk AI Agent
> Kerjakan `tickets/TICKET-01_Project_Setup_SQLite_and_Git.md` sesuai aturan di `02_AI_AGENT_INSTRUCTIONS.md`. Pastikan SQLite aktif, `.gitignore` diperketat, middleware `EnsureVulnModeEnabled` berfungsi, dan buat layout dasar serta halaman pemilihan mode di `/`.
