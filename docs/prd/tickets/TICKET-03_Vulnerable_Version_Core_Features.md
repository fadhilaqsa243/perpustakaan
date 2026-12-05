# TICKET-03: Implementasi Versi Vulnerable (`/vuln/*`: SQLi, XSS, IDOR)

- **Dependensi:** `TICKET-02`
- **Syarat Terkait:** Kondisi "Sebelum" untuk Syarat 8 (SQLi), Syarat 9 (XSS), dan Syarat 10 (IDOR)
- **Saran Commit Message:** `feat(vuln): implement vulnerable library routes for sqli, xss, and idor demo`

## 1. Tujuan
Membangun versi aplikasi yang sengaja rentan di bawah prefix `/vuln/*` (terproteksi middleware `vuln.only`) agar mahasiswa dapat mendemonstrasikan dan mengambil bukti serangan SQL Injection, Stored XSS, dan IDOR di `localhost`.

## 2. Ruang Lingkup & File yang Dibuat/Diubah
- `app/Http/Controllers/Vuln/AuthController.php`
- `app/Http/Controllers/Vuln/BukuController.php`
- `app/Http/Controllers/Vuln/PeminjamanController.php`
- `app/Http/Middleware/EnsureVulnSession.php` (guard sesi `vuln_user_id`, redirect ke `/vuln/login`)
- `resources/views/vuln/login.blade.php`
- `resources/views/vuln/register.blade.php`
- `resources/views/vuln/buku/index.blade.php`
- `resources/views/vuln/buku/form.blade.php`
- `resources/views/vuln/peminjaman/index.blade.php`
- `resources/views/vuln/peminjaman/form.blade.php`
- `resources/views/vuln/peminjaman/show.blade.php`
- `routes/web.php` (grup route `/vuln` dengan middleware `vuln.only`)

## 3. Spesifikasi Teknis (Celah yang Sengaja Dibuat)
1. **Login Rentan SQL Injection (`/vuln/login`):**
   - Query mentah:
     ```php
     $sql = "SELECT * FROM anggota WHERE email = '" . $request->email . "' AND password = '" . $request->password . "'";
     $users = DB::select($sql);
     ```
   - Jika `$users` tidak kosong, simpan `vuln_user_id` dan `vuln_user_role` ke session tanpa `Auth::attempt()`.
   - **Hasil Uji:** Memasukkan `' OR '1'='1` pada kolom email (password bebas) langsung masuk sebagai user pertama (`admin@perpus.test`).
   - Sediakan juga tombol/login normal (fallback cek `Hash::check` jika user mengetik email/password normal dari seeder) agar pengguna bisa login sebagai Fadil untuk menguji XSS & IDOR.
2. **Pencarian Buku Rentan SQL Injection (`/vuln/buku?q=...`):**
   - Query mentah:
     ```php
     $sql = "SELECT * FROM buku WHERE judul LIKE '%" . $q . "%' OR penulis LIKE '%" . $q . "%'";
     $buku = DB::select($sql);
     ```
   - **Hasil Uji:** Memasukkan `' OR '1'='1` pada kotak pencarian menampilkan seluruh data buku (atau payload UNION SQLite).
3. **Catatan Peminjaman Rentan Stored XSS (`/vuln/peminjaman`):**
   - Pengguna dapat menambah peminjaman baru dengan kolom teks bebas `catatan`.
   - Pada `resources/views/vuln/peminjaman/index.blade.php` dan `show.blade.php`, tampilkan catatan menggunakan raw Blade tag: `{!! $item->catatan !!}`.
   - **Hasil Uji:** Memasukkan `<script>alert('XSS')</script>` memunculkan pop-up alert browser saat halaman dibuka.
4. **Detail Peminjaman Rentan IDOR (`/vuln/peminjaman/{id}`):**
   - Ambil data langsung: `$peminjaman = Peminjaman::with(['anggota', 'buku'])->findOrFail($id);` tanpa mengecek apakah `$peminjaman->anggota_id` sama dengan user yang sedang login.
   - Tampilkan juga `no_telepon` anggota secara langsung di halaman detail.
   - **Hasil Uji:** Login sebagai Fadil (`id=2`), lalu ubah URL menjadi `/vuln/peminjaman/2` (milik Siti) -> data peminjaman Siti tampil utuh.
5. **Paritas Desain:** Semua halaman `/vuln/*` wajib memakai layout `layouts/app.blade.php` dan tampil **identik** dengan pasangan `/secure/*` (elemen, label, kelas CSS, struktur HTML 1:1). Perbedaan hanya boleh pada banner mode, data yang ditampilkan, dan perilaku keamanan (raw output/query). Rujuk `02_AI_AGENT_INSTRUCTIONS.md` §5.

## 4. Kriteria Penerimaan (Acceptance Criteria)
- [ ] Seluruh route `/vuln/*` dibungkus middleware `vuln.only`.
- [ ] Tampilan `/vuln/login`, `/vuln/buku`, `/vuln/peminjaman` identik dengan pasangan `/secure/*` (beda hanya banner mode + perilaku celah).
- [ ] Payload `' OR '1'='1` berhasil membypass `/vuln/login` dan membocorkan data di `/vuln/buku`.
- [ ] Payload `<script>alert('XSS')</script>` pada `catatan` memicu alert di `/vuln/peminjaman`.
- [ ] Login sebagai Fadil dan membuka `/vuln/peminjaman/2` menampilkan data milik Siti.
- [ ] CRUD buku & peminjaman berjalan di `/vuln/*` (tanpa cek role pada sebagian aksi demo) sebagai padanan fitur `/secure/*`.

## 5. Langkah Verifikasi
Jalankan `php artisan serve`, buka `http://127.0.0.1:8000/vuln/login`, dan uji ketiga skenario serangan di atas secara manual di browser.

## 6. Prompt Siap Pakai untuk AI Agent
> Kerjakan `tickets/TICKET-03_Vulnerable_Version_Core_Features.md`. Buat controller, view, dan route di bawah `/vuln/*` dengan middleware `vuln.only` untuk mendemonstrasikan SQLi (login & pencarian buku), Stored XSS (catatan peminjaman), dan IDOR (detail peminjaman).
