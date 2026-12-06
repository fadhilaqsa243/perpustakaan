# TICKET-02: Database Migrations, Eloquent Models, & Dummy Seeders

- **Dependensi:** `TICKET-01`
- **Syarat Terkait:** Ketentuan Tema NIM 61 (`buku`, `anggota`, `peminjaman`) & Akun Uji Fiktif
- **Saran Commit Message:** `feat: add sqlite migrations, models, and dummy seeders for library`

## 1. Tujuan
Membangun skema database SQLite lengkap untuk tema Perpustakaan (`anggota`, `buku`, `peminjaman`), mengonfigurasi autentikasi Laravel agar menggunakan model `Anggota`, dan membuat Seeder dengan minimal 3 akun uji fiktif (1 admin, 2 anggota biasa).

## 2. Ruang Lingkup & File yang Dibuat/Diubah
- `database/migrations/*_create_anggota_table.php`
- `database/migrations/*_create_buku_table.php`
- `database/migrations/*_create_peminjaman_table.php`
- `app/Models/Anggota.php` (extends `Authenticatable`)
- `app/Models/Buku.php`
- `app/Models/Peminjaman.php`
- `config/auth.php` (ubah provider `users` ke model `App\Models\Anggota`)
- `database/seeders/DatabaseSeeder.php`

## 3. Spesifikasi Teknis
1. **Tabel `anggota`:** `id`, `nama`, `email` (unique), `password`, `role` (`admin`/`anggota`, default `anggota`), `no_telepon` (text, nullable), `remember_token`, `timestamps`.
2. **Tabel `buku`:** `id`, `kode_buku` (unique), `judul`, `penulis`, `stok` (integer default 1), `timestamps`.
3. **Tabel `peminjaman`:** `id`, `anggota_id` (foreignId constrained ke `anggota` cascadeOnDelete), `buku_id` (foreignId constrained ke `buku` cascadeOnDelete), `tanggal_pinjam` (date), `tanggal_kembali` (date nullable), `status` (default `'dipinjam'`), `catatan` (text nullable), `timestamps`.
4. **Relasi Model:**
   - `Anggota` `hasMany(Peminjaman::class, 'anggota_id')`.
   - `Buku` `hasMany(Peminjaman::class, 'buku_id')`.
   - `Peminjaman` `belongsTo(Anggota::class, 'anggota_id')` dan `belongsTo(Buku::class, 'buku_id')`.
   - Tambahkan helper method `$anggota->isAdmin(): bool` di model `Anggota`.
5. **Seeder (`DatabaseSeeder.php`):**
   - Buat 3 akun fiktif:
     - `admin@perpus.test` (role: `admin`, password: `fadil12345678`, no_telepon: `081100000001`)
     - `fadil@perpus.test` (role: `anggota`, password: `fadil12345678`, no_telepon: `081200000002`)
     - `siti@perpus.test` (role: `anggota`, password: `fadil12345678`, no_telepon: `081300000003`)
   - **Catatan:** Password di seeder tetap di-hash dengan `Hash::make()` (untuk mode `/vuln` kita sediakan juga demo login raw SQLi di `TICKET-03`). Nomor telepon di seeder sementara plaintext dulu, nanti di-update agar terenkripsi saat `TICKET-05` selesai.
   - Buat minimal 5 data buku fiktif (topik keamanan komputer, jaringan, Linux, pemrograman, basis data).
   - Buat minimal 2 data peminjaman awal: 1 milik Fadil (`id=1`), 1 milik Siti (`id=2`) agar uji IDOR langsung bisa dilakukan.

## 4. Kriteria Penerimaan (Acceptance Criteria)
- [ ] `php artisan migrate:fresh --seed` berjalan sukses tanpa error di SQLite.
- [ ] Tabel `anggota` berisi 3 akun, `buku` berisi minimal 5 data, `peminjaman` berisi minimal 2 data.
- [ ] `config/auth.php` menggunakan model `App\Models\Anggota`.

## 5. Langkah Verifikasi
```bash
php artisan migrate:fresh --seed
sqlite3 database/database.sqlite "SELECT id, nama, email, role FROM anggota;"
sqlite3 database/database.sqlite "SELECT id, anggota_id, buku_id, status FROM peminjaman;"
```

## 6. Prompt Siap Pakai untuk AI Agent
> Kerjakan `tickets/TICKET-02_Database_Migrations_Models_and_Seeders.md`. Buat migration untuk tabel `anggota`, `buku`, dan `peminjaman`, atur model `Anggota` sebagai Authenticatable di `config/auth.php`, dan buat `DatabaseSeeder` dengan data fiktif sesuai spesifikasi.
