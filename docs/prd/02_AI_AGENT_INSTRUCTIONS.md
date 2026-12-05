# AI Coding Agent Instructions (Workspace Rules)

Ikuti seluruh aturan ini secara ketat saat mengerjakan setiap ticket pada project **Perpustakaan Mini Dual-Mode (Laravel + SQLite)**:

## 1. Prinsip Arsitektur
- **Satu Project, Dua Mode:** Selalu pisahkan kode rentan (`App\Http\Controllers\Vuln\*`, `resources/views/vuln/*`, prefix `/vuln`) dan kode aman (`App\Http\Controllers\Secure\*`, `resources/views/secure/*`, prefix `/secure`).
- **Jangan Mencampur Logika:** Kode keamanan di `/secure` tidak boleh melemahkan proteksi demi kompatibilitas `/vuln`, dan kode di `/vuln` harus secara akurat mendemonstrasikan celah sesuai syarat tugas (hanya diaktifkan saat `ENABLE_VULN_ROUTES=true`).
- **Database:** Gunakan **SQLite** (`database/database.sqlite`). Jangan mengubah driver ke MySQL/PostgreSQL.

## 2. Aturan Keamanan & Kerahasiaan
- **Jangan pernah** menuliskan nilai kunci enkripsi asli, password admin produksi, atau isi file `.env` ke dalam kode sumber atau dokumentasi yang di-commit.
- Gunakan `.env.example` dengan placeholder (misal `DATA_ENCRYPTION_KEY=`).
- Pastikan `.gitignore` selalu mengecualikan: `.env`, `*.pem`, `*.key`, `*.enc`, `backup.pass`, dan `database/database.sqlite` (kecuali jika diminta khusus, lebih baik gunakan migration + seeder).

## 3. Aturan Implementasi Kriptografi (Wajib Tepat)
- **Password (Syarat 2):** Gunakan `Illuminate\Support\Facades\Hash` (`bcrypt` atau `argon2id`). Dilarang menggunakan `md5()`, `sha1()`, atau `hash('sha256', ...)`.
- **Enkripsi No. Telepon (Syarat 3):** Jangan gunakan `Crypt::encryptString()` bawaan Laravel secara diam-diam karena default Laravel memakai `AES-256-CBC`. **Wajib** buat `App\Services\AesGcmService` menggunakan `openssl_encrypt` dengan cipher `aes-256-gcm`, kunci 256-bit dari `env('DATA_ENCRYPTION_KEY')`, dan nonce 12 byte acak (`random_bytes(12)`) di setiap enkripsi.

## 4. Alur Kerja per Ticket
- Kerjakan **hanya satu ticket** pada satu waktu sesuai instruksi pengguna.
- Jangan melompat ke fitur ticket berikutnya sebelum ticket saat ini selesai dan terverifikasi.
- Tampilan UI cukup sederhana dan bersih (boleh pakai CSS minimalis / PicoCSS / Bootstrap CDN lokal atau inline CSS ringan) — prioritas utama adalah kejelasan alur keamanan.
- Di akhir setiap ticket, selalu sertakan:
  1. Ringkasan file yang dibuat/diubah.
  2. Perintah terminal untuk menguji hasil ticket.
  3. Saran perintah `git add` dan `git commit` yang deskriptif.
