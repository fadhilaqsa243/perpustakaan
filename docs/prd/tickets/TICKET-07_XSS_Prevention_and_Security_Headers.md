# TICKET-07: Implementasi Anti-XSS & Security Headers (CSP)

- **Dependensi:** `TICKET-06`
- **Syarat Terkait:** Syarat 9 (Aman dari XSS)
- **Saran Commit Message:** `feat(secure): enforce Blade auto-escaping and add CSP security headers`

## 1. Tujuan
Memastikan seluruh data teks bebas milik pengguna (khususnya kolom `catatan` pada peminjaman, nama anggota, judul buku, dan parameter pencarian) di-escape otomatis di Blade serta menambahkan header keamanan HTTP dasar termasuk `Content-Security-Policy`.

## 2. Ruang Lingkup & File yang Dibuat/Diubah
- Audit seluruh file di `resources/views/secure/**/*.blade.php`
- `app/Http/Middleware/SecurityHeaders.php`
- `bootstrap/app.php` (registrasi alias `secure.headers`)
- `routes/web.php` (terapkan middleware `secure.headers` pada grup `/secure`)
- `public/js/confirm.js` + `resources/views/layouts/app.blade.php` (hapus `onsubmit` inline agar patuh CSP)
- `tests/Feature/SecurityHeadersTest.php`

## 3. Spesifikasi Teknis
1. **Audit Output Encoding:**
   - Pastikan **tidak ada satu pun** penggunaan `{!! ... !!}` untuk data pengguna di seluruh folder `resources/views/secure/`.
   - Seluruh output variabel wajib memakai `{{ $variable }}` (Blade auto-escaping via `htmlspecialchars`).
2. **Middleware `SecurityHeaders`:**
   Tambahkan header berikut pada response grup `/secure`:
   - `Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; object-src 'none'; frame-ancestors 'none';`
   - `X-Content-Type-Options: nosniff`
   - `X-Frame-Options: DENY`
   - `Referrer-Policy: strict-origin-when-cross-origin`

## 4. Kriteria Penerimaan (Acceptance Criteria)
- [ ] Memasukkan `<script>alert('XSS')</script>` pada kolom `catatan` peminjaman di `/secure/peminjaman` tidak memicu pop-up alert.
- [ ] Di halaman HTML, payload tampil aman sebagai teks literal `<script>alert('XSS')</script>`.
- [ ] Header `Content-Security-Policy` muncul di tab Network Developer Tools pada route `/secure/*`.
- [ ] Perubahan anti-XSS tidak mengubah tampilan: halaman `/secure/peminjaman` tetap identik dengan `/vuln/peminjaman` (beda hanya banner mode dan rendering payload).

## 5. Langkah Verifikasi
```bash
grep -rn "{!!" resources/views/secure/ || echo "AMAN: Tidak ada unescaped output di views/secure"
```
Lalu uji langsung di browser dengan menyimpan payload `<script>alert('XSS')</script>` pada catatan peminjaman.

## 6. Prompt Siap Pakai untuk AI Agent
> Kerjakan `tickets/TICKET-07_XSS_Prevention_and_Security_Headers.md`. Audit semua view di `resources/views/secure/` agar tidak ada `{!! !!}` untuk input user, lalu tambahkan middleware `SecurityHeaders` (termasuk `Content-Security-Policy`) pada route `/secure/*`.
