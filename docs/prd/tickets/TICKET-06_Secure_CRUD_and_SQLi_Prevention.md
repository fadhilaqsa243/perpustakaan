# TICKET-06: Implementasi CRUD Aman & Pencarian Anti-SQL Injection

- **Dependensi:** `TICKET-05`
- **Syarat Terkait:** Syarat 8 (Aman dari SQL Injection) & Fitur Minimal CRUD + Pencarian
- **Saran Commit Message:** `feat(secure): implement parameterized CRUD and SQLi-safe book search`

## 1. Tujuan
Membangun fitur CRUD lengkap untuk `buku` dan `peminjaman` serta fitur pencarian buku pada versi `/secure/*` yang 100% menggunakan Eloquent ORM / Prepared Statement sehingga kebal terhadap SQL Injection.

## 2. Ruang Lingkup & File yang Dibuat/Diubah
- `app/Http/Controllers/Secure/BukuController.php`
- `app/Http/Controllers/Secure/PeminjamanController.php`
- `app/Http/Middleware/EnsureAdmin.php`
- `resources/views/secure/buku/` (`index.blade.php`, `form.blade.php`)
- `resources/views/secure/peminjaman/` (`index.blade.php`, `form.blade.php`, `show.blade.php`)
- `routes/web.php` (grup `/secure` dengan middleware `auth` + `admin`)
- `tests/Feature/SecureCrudTest.php`

## 3. Spesifikasi Teknis
1. **Pencarian Buku Aman (`/secure/buku?q=...`):**
   - Gunakan Eloquent parameter binding:
     ```php
     $buku = Buku::when($q, function ($query, $q) {
         $query->where('judul', 'LIKE', '%' . $q . '%')
               ->orWhere('penulis', 'LIKE', '%' . $q . '%');
     })->orderBy('judul')->get();
     ```
   - Dilarang keras ada `DB::raw` atau penggabungan string variabel user di dalam query SQL.
2. **CRUD Buku (Khusus Admin):**
   - Lindungi route `create`, `store`, `edit`, `update`, `destroy` dengan middleware `admin` (`EnsureAdmin`: cek `Auth::user()?->isAdmin()`, jika tidak `abort(403)`).
   - Validasi input ketat (`kode_buku`, `judul`, `penulis`, `stok` integer min 0).
3. **CRUD Peminjaman:**
   - Anggota dapat membuat peminjaman baru (memilih buku yang stok > 0, mengisi `catatan`). Saat dipinjam, `anggota_id` diambil dari `Auth::id()` (bukan dari input form!).
   - Daftar peminjaman (`/secure/peminjaman`): jika `admin`, tampilkan semua; jika `anggota`, filter `where('anggota_id', Auth::id())`.
   - Admin dapat mengubah status peminjaman (`dipinjam` / `dikembalikan`) dan menghapus data peminjaman.
4. **Paritas Desain:** View `/secure/buku`, `/secure/peminjaman`, dan detailnya wajib 1:1 dengan versi `/vuln` (layout, tabel, tombol, kelas CSS). Beda hanya banner mode dan perilaku keamanan. Rujuk `02_AI_AGENT_INSTRUCTIONS.md` §5.

## 4. Kriteria Penerimaan (Acceptance Criteria)
- [ ] Seluruh operasi CRUD buku dan peminjaman berjalan lancar.
- [ ] Tampilan `/secure/buku` & `/secure/peminjaman` identik dengan pasangan `/vuln` (beda hanya banner mode).
- [ ] Memasukkan payload `' OR '1'='1` pada pencarian `/secure/buku` tidak menampilkan seluruh buku (hasil 0 data).
- [ ] Memasukkan payload `' OR '1'='1` pada `/secure/login` ditolak dengan pesan error validasi/kredensial.
- [ ] Pengguna biasa (`anggota`) mendapat HTTP 403 jika mencoba mengakses halaman tambah/edit/hapus buku.

## 5. Langkah Verifikasi
Uji di browser:
1. Login sebagai `admin@perpus.test`, coba tambah, edit, cari, dan hapus buku.
2. Masukkan `' OR '1'='1` di kotak pencarian `/secure/buku` dan bandingkan hasilnya dengan `/vuln/buku`.

## 6. Prompt Siap Pakai untuk AI Agent
> Kerjakan `tickets/TICKET-06_Secure_CRUD_and_SQLi_Prevention.md`. Buat CRUD lengkap `BukuController` (khusus admin untuk tulis/hapus) dan `PeminjamanController` di `/secure/*` menggunakan Eloquent ORM/Prepared Statement sepenuhnya tanpa raw SQL concatenation.
