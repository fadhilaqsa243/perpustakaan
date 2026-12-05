# TICKET-04: Implementasi Autentikasi Aman & Password Hash + Salt

- **Dependensi:** `TICKET-02`
- **Syarat Terkait:** Syarat 2 (Password Disimpan dengan Hash + Salt)
- **Saran Commit Message:** `feat(secure): implement secure registration, login, logout with bcrypt hashing`

## 1. Tujuan
Membangun sistem registrasi, login, dan logout yang aman pada versi `/secure/*` dengan kebijakan password minimal 8 karakter, hashing lambat + salt unik otomatis (`bcrypt`/`Argon2`), serta terminasi sesi yang bersih.

## 2. Ruang Lingkup & File yang Dibuat/Diubah
- `app/Http/Controllers/Secure/AuthController.php`
- `resources/views/secure/register.blade.php`
- `resources/views/secure/login.blade.php`
- `resources/views/secure/dashboard.blade.php`
- `resources/views/vuln/dashboard.blade.php` (padanan paritas UI)
- `routes/web.php` (route `/secure/register`, `/secure/login`, `/secure/logout`, `/secure/dashboard`)

## 3. Spesifikasi Teknis
1. **Registrasi (`/secure/register`):**
   - Validasi Laravel:
     - `nama`: `required|string|max:100`
     - `email`: `required|email|unique:anggota,email`
     - `no_telepon`: `required|string|max:30`
     - `password`: `required|string|min:8|confirmed`
   - Simpan password menggunakan `Hash::make($validated['password'])`.
   - Role selalu diset otomatis ke `'anggota'` (tidak menerima input `role` dari form untuk mencegah mass-assignment privilege escalation).
2. **Login (`/secure/login`):**
   - Gunakan `Auth::attempt(['email' => $email, 'password' => $password])` (menggunakan prepared statement + verifikasi hash aman).
   - Panggil `$request->session()->regenerate()` setelah login berhasil untuk mencegah session fixation.
   - Jangan bocorkan apakah email atau password yang salah (pesan error generik: *"Email atau password salah."*).
3. **Logout (`/secure/logout`):**
   - Menggunakan method `POST` (dengan `@csrf`).
   - Panggil `Auth::logout()`, `$request->session()->invalidate()`, dan `$request->session()->regenerateToken()`.
4. **Paritas Desain:** View login/registrasi `/secure` wajib 1:1 dengan `resources/views/vuln/login.blade.php` (layout, label, kelas CSS, urutan elemen). Beda hanya banner mode dan perilaku autentikasi. Rujuk `02_AI_AGENT_INSTRUCTIONS.md` §5.

## 4. Kriteria Penerimaan (Acceptance Criteria)
- [ ] Registrasi menolak password kurang dari 8 karakter.
- [ ] Tampilan `/secure/login` & `/secure/register` identik dengan pasangan `/vuln/login` (beda hanya banner mode).
- [ ] Tidak ada password plaintext di database SQLite maupun file log.
- [ ] Dua akun dengan password identik (`fadil@perpus.test` & `siti@perpus.test`, atau 2 akun baru hasil registrasi) memiliki nilai hash yang berbeda di kolom `anggota.password`.
- [ ] Login dan logout berfungsi normal di `/secure/*`.

## 5. Langkah Verifikasi
```bash
sqlite3 database/database.sqlite "SELECT email, substr(password, 1, 30) AS hash_preview FROM anggota;"
```
Pastikan hash diawali `$2y$` (bcrypt) atau `$argon2id$` dan hash Fadil berbeda dengan Siti.

## 6. Prompt Siap Pakai untuk AI Agent
> Kerjakan `tickets/TICKET-04_Secure_Auth_and_Password_Hashing.md`. Buat fitur register (min 8 karakter, Hash::make), login (Auth::attempt + session regenerate), logout (invalidate + regenerateToken), dan dashboard dasar di bawah `/secure/*`.
