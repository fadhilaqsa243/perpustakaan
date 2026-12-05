# TICKET-05: Implementasi Enkripsi AES-256-GCM untuk Nomor Telepon

- **Dependensi:** `TICKET-04`
- **Syarat Terkait:** Syarat 3 (Satu Data Sensitif Dienkripsi dengan AES-GCM)
- **Saran Commit Message:** `feat(secure): add AES-256-GCM encryption service for anggota phone numbers`

## 1. Tujuan
Mengamankan kolom sensitif `anggota.no_telepon` menggunakan enkripsi autentikasi **AES-256-GCM** dengan kunci 256-bit dari `.env` dan nonce acak 12 byte baru pada setiap proses enkripsi.

## 2. Ruang Lingkup & File yang Dibuat/Diubah
- `app/Services/AesGcmService.php`
- `app/Http/Controllers/Secure/AuthController.php` (enkripsi `no_telepon` saat registrasi)
- `app/Http/Controllers/Secure/AnggotaController.php` (tampilkan profil / daftar anggota dengan dekripsi hanya untuk pemilik/admin)
- `app/Http/Controllers/Vuln/AnggotaController.php` (padanan paritas: profil & daftar anggota plaintext, tanpa cek admin)
- `database/seeders/DatabaseSeeder.php` (update agar `no_telepon` akun seeder dienkripsi dengan `AesGcmService`)
- `resources/views/secure/anggota/index.blade.php` & `profil.blade.php`
- `resources/views/vuln/anggota/index.blade.php` & `vuln/profil.blade.php` (padanan paritas)
- `tests/Feature/AesGcmTest.php`

## 3. Spesifikasi Teknis
1. **Generate Kunci 256-bit:**
   Buat kunci 32 byte (64 karakter hex) di `.env` lokal:
   ```bash
   php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
   ```
   Simpan sebagai `DATA_ENCRYPTION_KEY=<64_hex_chars>` di `.env` (jangan di-commit).
2. **`App\Services\AesGcmService`:**
   - Ambil kunci dari `config('security.data_encryption_key')`, konversi via `hex2bin()`, validasi panjang tepat 32 byte (256 bit).
   - Method `encrypt(string $plaintext): string`:
     - Generate `$nonce = random_bytes(12);` (12 byte acak setiap panggilan).
     - Enkripsi: `$ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);`
     - Gabungkan `base64_encode($nonce . $tag . $ciphertext)`.
   - Method `decrypt(string $encoded): string`:
     - Decode Base64, pecah `$nonce = substr($raw, 0, 12)`, `$tag = substr($raw, 12, 16)`, `$ciphertext = substr($raw, 28)`.
     - Dekripsi via `openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag)`.
     - Lempar exception jika dekripsi gagal (misal ciphertext dimodifikasi/kunci salah).
3. **Integrasi:**
   - Saat registrasi di `/secure/register` atau update profil, simpan `no_telepon` dalam bentuk terenkripsi.
   - Saat menampilkan profil anggota sendiri (`/secure/profil`) atau daftar anggota untuk `admin` (`/secure/anggota`), dekripsi `no_telepon` sebelum dikirim ke View.
   - Berikan penanganan graceful (misal tampilkan `[Data tidak terenkripsi / legacy]` jika ada data plaintext lama dari mode vuln).

## 4. Kriteria Penerimaan (Acceptance Criteria)
- [ ] Di SQLite, kolom `anggota.no_telepon` berisi string Base64 acak yang tidak terbaca.
- [ ] Dua enkripsi dari nomor telepon yang sama menghasilkan ciphertext berbeda (membuktikan nonce 12 byte unik).
- [ ] Di halaman web `/secure/profil` dan `/secure/anggota` (khusus admin), nomor telepon tampil terbaca normal.
- [ ] Kunci `DATA_ENCRYPTION_KEY` tidak ada di dalam kode sumber maupun Git.

## 5. Langkah Verifikasi
```bash
php artisan migrate:fresh --seed
sqlite3 database/database.sqlite "SELECT email, no_telepon FROM anggota;"
```

## 6. Prompt Siap Pakai untuk AI Agent
> Kerjakan `tickets/TICKET-05_AES_GCM_Encryption_for_Phone_Number.md`. Buat `AesGcmService` memakai `aes-256-gcm` dengan kunci 256-bit dari `.env` dan nonce 12 byte acak, lalu integrasikan pada registrasi, profil, halaman admin anggota, dan `DatabaseSeeder`.
