# TICKET-08: Implementasi Anti-IDOR (Policy) & Secure Session Cookies

- **Dependensi:** `TICKET-07`
- **Syarat Terkait:** Syarat 10 (Aman dari IDOR dan Sesi Lemah)
- **Saran Commit Message:** `feat(secure): add PeminjamanPolicy anti-IDOR and harden session cookie flags`

## 1. Tujuan
Melindungi riwayat peminjaman anggota lain dari akses tidak sah (IDOR) melalui otorisasi sisi server (`PeminjamanPolicy`) dan mengamankan cookie sesi dengan flag `HttpOnly`, `Secure`, dan `SameSite=Lax`.

## 2. Ruang Lingkup & File yang Dibuat/Diubah
- `app/Policies/PeminjamanPolicy.php`
- `app/Http/Controllers/Secure/PeminjamanController.php` (pasang `Gate::authorize(...)`)
- `config/session.php` & `.env.example` (cookie `HttpOnly`/`Secure`/`SameSite=Lax`, driver `file`)
- `tests/Feature/SecureIdorTest.php`

## 3. Spesifikasi Teknis
1. **Server-Side Ownership Check (`PeminjamanPolicy`):**
   - `view(Anggota $user, Peminjaman $peminjaman): bool` -> return `$peminjaman->anggota_id === $user->id || $user->isAdmin();`
   - `update(Anggota $user, Peminjaman $peminjaman): bool` -> return `$user->isAdmin();` (atau pemilik jika hanya edit catatan).
   - `delete(Anggota $user, Peminjaman $peminjaman): bool` -> return `$user->isAdmin();`
   - Terapkan pengecekan di `show`, `edit`, `update`, dan `destroy` pada `Secure\PeminjamanController`. Jika tidak berhak, server wajib mengembalikan HTTP **403 Forbidden**.
2. **Pengamanan Cookie Sesi:**
   Pastikan di `.env.example` dan `config/session.php`:
   ```env
   SESSION_DRIVER=file
   SESSION_HTTP_ONLY=true
   SESSION_SECURE_COOKIE=true
   SESSION_SAME_SITE=lax
   ```
   *(Catatan: saat pengujian lokal di `http://127.0.0.1:8000` tanpa HTTPS, `SESSION_SECURE_COOKIE` bisa sementara `false`, lalu wajib diset `true` saat berjalan di HTTPS VM Ubuntu untuk bukti Developer Tools).*

## 4. Kriteria Penerimaan (Acceptance Criteria)
- [x] Login sebagai `fadil@perpus.test`, lalu akses `/secure/peminjaman/2` (milik Siti) -> ditolak dengan **403 Forbidden**.
- [x] Login sebagai `fadil@perpus.test`, lalu akses `/secure/peminjaman/1` (milik Fadil) -> berhasil **200 OK**.
- [x] Login sebagai `admin@perpus.test`, akses `/secure/peminjaman/1` dan `/2` -> keduanya berhasil **200 OK**.
- [x] Cookie sesi memiliki flag `HttpOnly`, `Secure` (di HTTPS), dan `SameSite=Lax` di Developer Tools -> Application -> Cookies.
- [x] Halaman detail `/secure/peminjaman/{id}` tetap tampil identik dengan `/vuln/peminjaman/{id}` (beda hanya banner mode dan penanganan 403).

## 5. Langkah Verifikasi
Uji lintas akun Fadil vs Siti pada `/vuln/peminjaman/2` (berhasil bocor) vs `/secure/peminjaman/2` (403 Forbidden), dan periksa flag cookie di DevTools browser.

## 6. Prompt Siap Pakai untuk AI Agent
> Kerjakan `tickets/TICKET-08_IDOR_Prevention_and_Secure_Session.md`. Buat `PeminjamanPolicy`, terapkan otorisasi di `Secure\PeminjamanController` untuk mencegah IDOR (return 403), dan pastikan konfigurasi cookie sesi `HttpOnly`, `Secure`, serta `SameSite=Lax` sudah tepat.
