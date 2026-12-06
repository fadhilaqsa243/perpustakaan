# Product Requirements Document (PRD)
## Sistem Informasi Perpustakaan Mini (Dual-Mode: Vulnerable & Secure)

| Atribut | Detail |
| :--- | :--- |
| **Nama Project** | Perpustakaan Mini Dual-Mode (Keamanan Sistem Komputer) |
| **Referensi NIM** | 61 (Digit terakhir `1` -> Tema: **Perpustakaan**) |
| **Framework & Bahasa** | Laravel 11/12 (PHP 8.2+) |
| **Database** | SQLite (`database/database.sqlite`) |
| **Target Server** | VM Ubuntu LTS (Server/Desktop, RAM min 2 GB, Host-Only/Internal Network) |
| **Web Server / Proxy** | Nginx + PHP-FPM dengan HTTPS (Self-Signed Certificate) |

---

## 1. Latar Belakang & Tujuan
Project ini bertujuan membangun satu aplikasi web perpustakaan sederhana berbasis Laravel dan SQLite yang mengimplementasikan **dua versi dalam satu repositori**:
1. **Versi Vulnerable (`/vuln/*`):** Sengaja dibuat memiliki celah keamanan (SQL Injection, Stored XSS, IDOR, penyimpanan plaintext, dan sesi lemah) untuk mendemonstrasikan eksploitasi sebelum perbaikan di lingkungan `localhost`.
2. **Versi Secure (`/secure/*`):** Implementasi aman yang memenuhi seluruh 10 syarat keamanan aplikasi web dan infrastruktur Linux, sehingga perbandingan kondisi **sebelum dan sesudah** dapat dibuktikan secara langsung.

---

## 2. Ketentuan Khusus Tema (NIM Berakhiran 1)
Berdasarkan tabel ketentuan tugas untuk digit terakhir NIM `0` atau `1`:
- **Tema Aplikasi:** Perpustakaan
- **Tabel Data Utama:** `buku`, `anggota`, `peminjaman`
- **Data Sensitif yang Dienkripsi (Syarat 3):** Nomor telepon anggota (`anggota.no_telepon`) menggunakan **AES-256-GCM** dengan nonce acak 12 byte.
- **Data yang Dijaga dari IDOR (Syarat 10):** Riwayat peminjaman anggota lain (`peminjaman/{id}`).
- **Kolom Teks Bebas untuk Uji XSS (Syarat 9):** Kolom `catatan` pada tabel `peminjaman`.

---

## 3. Arsitektur Dual-Mode dalam Satu Project Laravel
Agar pengujian *before-after* mudah dilakukan dan kode tetap bersih, pemisahan dilakukan melalui namespace Controller, Route Prefix, dan direktori View:

| Layer | Versi Vulnerable | Versi Secure |
| :--- | :--- | :--- |
| **URL Prefix** | `/vuln/*` | `/secure/*` |
| **Middleware Pembatas** | `VulnModeOnly` (hanya aktif jika `ENABLE_VULN_ROUTES=true` dan IP `127.0.0.1`/`::1`) | `web`, `auth` (khusus halaman terproteksi), `SecurityHeaders` |
| **Controllers** | `App\Http\Controllers\Vuln\*` | `App\Http\Controllers\Secure\*` |
| **Views (Blade)** | `resources/views/vuln/*` | `resources/views/secure/*` |
| **Database** | `database/database.sqlite` | `database/database.sqlite` |

> **Catatan Isolasi:** Halaman utama (`/`) menampilkan tombol pemilihan mode. Jika `ENABLE_VULN_ROUTES=false` (kondisi produksi/HTTPS di VM), seluruh route `/vuln/*` wajib mengembalikan HTTP `404 Not Found`.

---

## 4. Peran Pengguna & Akun Uji Fiktif
Aplikasi memiliki dua peran (`admin` dan `anggota`). Seluruh data wajib fiktif:

| Nama | Email | Role | Password Uji (Seeder) | Tujuan Pengujian |
| :--- | :--- | :--- | :--- | :--- |
| Admin Perpus | `admin@perpus.test` | `admin` | `Password123!` | Mengelola semua buku, anggota, dan peminjaman |
| Fadil | `fadil@perpus.test` | `anggota` | `fadil12345678` | Akun pengguna biasa A (uji IDOR & uji hash) |
| Siti Rahma | `siti@perpus.test` | `anggota` | `Rahasia123!` | Akun pengguna biasa B (pemilik data target IDOR) |

---

## 5. Skema Database (SQLite)

### 5.1 Tabel `anggota` (Authenticable User Model)
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | INTEGER (PK, AI) | ID unik anggota |
| `nama` | VARCHAR(100) | Nama lengkap anggota |
| `email` | VARCHAR(150) UNIQUE | Email login |
| `password` | VARCHAR(255) | Plaintext pada pendaftaran `/vuln` (opsional demo) atau bcrypt/Argon2 pada `/secure` |
| `role` | VARCHAR(20) | `'admin'` atau `'anggota'` (default `'anggota'`) |
| `no_telepon` | TEXT | Plaintext di mode `/vuln`; **Base64(nonce[12] + tag[16] + ciphertext)** hasil AES-256-GCM di mode `/secure` |
| `remember_token` | VARCHAR(100) NULL | Token Laravel Auth |
| `created_at`, `updated_at` | TIMESTAMP | Timestamp standar |

### 5.2 Tabel `buku`
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | INTEGER (PK, AI) | ID unik buku |
| `kode_buku` | VARCHAR(30) UNIQUE | Kode katalog (misal: `BK-001`) |
| `judul` | VARCHAR(200) | Judul buku (target pencarian SQLi) |
| `penulis` | VARCHAR(150) | Nama penulis |
| `stok` | INTEGER | Jumlah stok tersedia (>= 0) |
| `created_at`, `updated_at` | TIMESTAMP | Timestamp standar |

### 5.3 Tabel `peminjaman`
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | INTEGER (PK, AI) | ID transaksi peminjaman (target IDOR di URL `/peminjaman/{id}`) |
| `anggota_id` | INTEGER (FK -> `anggota.id`) | Pemilik transaksi peminjaman |
| `buku_id` | INTEGER (FK -> `buku.id`) | Buku yang dipinjam |
| `tanggal_pinjam` | DATE | Tanggal peminjaman |
| `tanggal_kembali` | DATE NULL | Tanggal pengembalian |
| `status` | VARCHAR(20) | `'dipinjam'` atau `'dikembalikan'` |
| `catatan` | TEXT NULL | Kolom teks bebas (target uji Stored XSS) |
| `created_at`, `updated_at` | TIMESTAMP | Timestamp standar |

---

## 6. Spesifikasi Fungsional
1. **Autentikasi:**
   - Registrasi anggota baru (Nama, Email, No. Telepon, Password minimal 8 karakter).
   - Login & Logout.
2. **Manajemen Buku (CRUD & Pencarian):**
   - Semua pengguna terautentikasi dapat melihat daftar buku dan mencari buku berdasarkan judul/penulis.
   - Hanya `admin` yang dapat menambah, mengubah, dan menghapus data buku.
3. **Manajemen Anggota:**
   - `admin` dapat melihat daftar anggota (dengan nomor telepon yang didekripsi saat ditampilkan).
   - `anggota` dapat melihat/memperbarui profil miliknya sendiri.
4. **Manajemen Peminjaman (CRUD):**
   - `anggota` dapat membuat peminjaman buku baru (mengisi kolom `catatan`), melihat daftar peminjaman miliknya, dan melihat detail `/peminjaman/{id}` miliknya.
   - `admin` dapat melihat seluruh peminjaman, mengubah status (`dipinjam` -> `dikembalikan`), dan menghapus data peminjaman.

---

## 7. Pemetaan Detail 10 Syarat Keamanan

### Syarat 1: Tabel Risiko (Dokumentasi)
- Memilih 5 aset utama: (1) Database SQLite (`database.sqlite`), (2) File konfigurasi rahasia (`.env`), (3) Server VM Ubuntu, (4) File backup terenkripsi, (5) Kode sumber aplikasi Laravel.
- Kolom: Aset | Ancaman | Kelemahan | Dampak | Prinsip CIA | Kontrol | Syarat Terkait.
- Mencakup ketiga prinsip CIA, minimal 5 syarat berbeda (Syarat 2-10), minimal 1 kontrol korektif (Syarat 7), plus paragraf alasan risiko tertinggi.

### Syarat 2: Password Hash + Salt
- Menggunakan `Hash::make()` (bcrypt/Argon2id) yang otomatis menghasilkan salt unik.
- Validasi panjang password minimal 8 karakter.
- Verifikasi menggunakan `Hash::check()` / `Auth::attempt()`.
- **Bukti:** Screenshot isi tabel `anggota` di SQLite menunjukkan dua akun dengan password identik (mis. dua akun hasil registrasi) memiliki hash berbeda; hash `fadil@perpus.test` juga tidak sama dengan `siti@perpus.test`.

### Syarat 3: Enkripsi Data Sensitif (AES-256-GCM)
- Target: kolom `anggota.no_telepon`.
- Service: `App\Services\AesGcmService`.
- Kunci 256-bit (64 karakter hex) disimpan di `.env` (`DATA_ENCRYPTION_KEY`) dan `.env` wajib masuk `.gitignore`.
- Setiap enkripsi membuat nonce acak 12 byte (`random_bytes(12)`), menghasilkan ciphertext + authentication tag (16 byte), lalu digabung `nonce || tag || ciphertext` dan di-encode Base64.
- Dekripsi hanya dijalankan saat ditampilkan ke pemilik data atau admin.

### Syarat 4: HTTPS dengan Sertifikat Self-Signed
- OpenSSL: `openssl req -x509 -newkey rsa:2048 -nodes -keyout key.pem -out cert.pem -days 365 -subj "/CN=localhost"`.
- Permission kunci privat: `chmod 600 key.pem`.
- Dipasang di Nginx sebagai reverse proxy ke PHP-FPM Laravel.
- HTTP port 80 di-redirect permanen (301) ke HTTPS port 443 atau ditutup di firewall.

### Syarat 5: Hardening Server Linux (Ubuntu LTS)
- Akun admin non-root (`admin_app` di grup `sudo`).
- Akun layanan tanpa login shell (`appsvc` dengan `/usr/sbin/nologin`) sebagai pemilik file aplikasi & `.env`.
- Permission: `.env` dan `key.pem` = `600`; direktori kode tidak boleh *world-writable* (`o-w`).
- SSH (`/etc/ssh/sshd_config`): `PermitRootLogin no`, `MaxAuthTries 3`.
- Sistem terbarui (`apt update && apt upgrade`) dan layanan tidak perlu dinonaktifkan.

### Syarat 6: Firewall Default Deny (UFW)
- `ufw default deny incoming`, `ufw default allow outgoing`.
- Izinkan port `22/tcp` khusus dari IP klien uji dan port `443/tcp`.
- Bukti perbandingan hasil `nmap -sV <IP_SERVER>` sebelum dan sesudah UFW aktif.

### Syarat 7: Backup Otomatis & Uji Restore
- Skrip `scripts/backup.sh`: arsipkan `database/database.sqlite` dan konfigurasi penting -> enkripsi dengan `openssl enc -aes-256-cbc -pbkdf2 -salt` -> catat hash `sha256sum` -> simpan salinan ke lokasi terpisah.
- Dijadwalkan via `cron` (contoh: tiap hari pukul 02:00).
- Uji restore dengan `scripts/restore.sh`: catat jumlah baris, hapus sebagian data uji, jalankan restore, verifikasi jumlah baris dan hash kembali utuh, serta catat durasi restore.

### Syarat 8: Pencegahan SQL Injection
- **Vulnerable (`/vuln/login` & `/vuln/buku`):** Menggunakan `DB::select("SELECT ... '" . $input . "'")`. Payload `' OR '1'='1` berhasil membypass login / membocorkan semua buku.
- **Secure (`/secure/login` & `/secure/buku`):** Menggunakan Eloquent ORM & Prepared Statement (`?` binding). Payload yang sama gagal.

### Syarat 9: Pencegahan XSS (Cross-Site Scripting)
- **Vulnerable (`/vuln/peminjaman`):** Render kolom `catatan` menggunakan `{!! $item->catatan !!}`. Payload `<script>alert('XSS')</script>` memunculkan pop-up.
- **Secure (`/secure/peminjaman`):** Render menggunakan `{{ $item->catatan }}` (auto-escape HTML) + header `Content-Security-Policy` dasar. Payload tampil sebagai teks biasa.

### Syarat 10: Pencegahan IDOR & Pengamanan Sesi
- **Vulnerable (`/vuln/peminjaman/{id}`):** Mengambil `Peminjaman::findOrFail($id)` tanpa cek kepemilikan. Fadil bisa mengakses riwayat peminjaman milik Siti.
- **Secure (`/secure/peminjaman/{id}`):** Verifikasi server-side (`PeminjamanPolicy` / cek `$peminjaman->anggota_id === Auth::id() || Auth::user()->role === 'admin'`, jika gagal return `403`).
- Pengaturan cookie sesi: `SESSION_HTTP_ONLY=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`.
- Logout memanggil `Auth::logout()`, `session()->invalidate()`, dan `session()->regenerateToken()`.

---

## 8. Standar Kualitas & Deliverable
- **Git History:** Minimal 10 commit bertahap (1 ticket = minimal 1 commit deskriptif).
- **Automated Tests:** PHPUnit/Pest feature tests yang memverifikasi perilaku vulnerable vs secure.
- **Laporan PDF:** `NIM_Nama_Laporan.pdf` (maksimal 6 halaman isi + 4 halaman lampiran).
- **Video Demo:** `NIM_Nama_Video.mp4` (maksimal 5 menit, menampilkan `whoami; date`, demo HTTPS, syarat 2-7, before-after syarat 8-10).
