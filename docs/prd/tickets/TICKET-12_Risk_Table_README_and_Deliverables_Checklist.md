# TICKET-12: Tabel Risiko, README Final, & Checklist Laporan/Video

- **Dependensi:** `TICKET-11`
- **Syarat Terkait:** Syarat 1 (Tabel Risiko) & Kelengkapan Pengumpulan (README, Laporan PDF, Video Demo)
- **Saran Commit Message:** `docs: add risk assessment table, final README, and deliverables checklist`

## 1. Tujuan
Menyusun dokumentasi akhir repositori (`README.md`), draf Syarat 1 (Tabel Risiko 5 Aset spesifik aplikasi Perpustakaan), serta checklist bukti untuk Laporan PDF dan Video Demo 5 menit.

## 2. Ruang Lingkup & File yang Dibuat/Diubah
- `README.md` (root project — panduan instalasi, daftar akun uji fiktif, perbandingan `/vuln` vs `/secure`)
- `docs/SYARAT_01_TABEL_RISIKO.md` (5 aset, prinsip CIA lengkap, rujukan Syarat 2-10, kontrol korektif, paragraf risiko tertinggi)
- `docs/CHECKLIST_LAPORAN_DAN_VIDEO.md` (struktur laporan PDF 6 halaman + skrip/timeline video demo 5 menit + checklist bukti `whoami; date`)

## 3. Spesifikasi Teknis
1. **`README.md` Final:**
   - Cara setup lokal (`composer install`, `cp .env.example .env`, generate `APP_KEY` & `DATA_ENCRYPTION_KEY`, `php artisan migrate:fresh --seed`).
   - Tabel akun uji fiktif (`admin@perpus.test`, `fadil@perpus.test`, `siti@perpus.test`).
   - Tabel perbandingan jelas antara versi `/vuln` dan `/secure`.
2. **`docs/SYARAT_01_TABEL_RISIKO.md`:**
   - 5 aset spesifik:
     1. Database SQLite (`database/database.sqlite` — tabel `anggota`, `peminjaman`)
     2. File konfigurasi rahasia (`.env` berisi `DATA_ENCRYPTION_KEY`)
     3. Server VM Ubuntu LTS & layanan SSH/Nginx
     4. Berkas backup database (`/backup/*.tar.gz.enc`)
     5. Kode aplikasi Laravel (Controller & Blade Views)
   - Pastikan mencakup **Confidentiality**, **Integrity**, dan **Availability**, minimal 5 syarat berbeda, dan minimal 1 kontrol korektif (Syarat 7).
   - Sertakan draf 3-5 kalimat penjelasan risiko tertinggi dan alasannya.
3. **`docs/CHECKLIST_LAPORAN_DAN_VIDEO.md`:**
   - Daftar tangkapan layar yang wajib diambil (termasuk reminder menjalankan `whoami; date`).
   - Rundown video demo 5 menit (0:00-0:30, 0:30-1:30, 1:30-3:15, 3:15-4:30, 4:30-5:00).
   - Template tabel deklarasi bantuan (AI/teman/sumber).

## 4. Kriteria Penerimaan (Acceptance Criteria)
- [x] `README.md` jelas dan dapat diikuti untuk menjalankan project dari nol.
- [x] `SYARAT_01_TABEL_RISIKO.md` memenuhi seluruh rubrik Syarat 1.
- [x] Jumlah commit Git minimal 10 commit bertahap, dan tidak ada file sensitif (`.env`, `*.pem`) di `git status` / `git ls-files`.

## 5. Langkah Verifikasi
```bash
git log --oneline | wc -l
git ls-files | grep -E "\.env$|\.pem$|\.key$|\.sqlite$" || echo "AMAN: Tidak ada file rahasia di Git"
```

## 6. Prompt Siap Pakai untuk AI Agent
> Kerjakan `tickets/TICKET-12_Risk_Table_README_and_Deliverables_Checklist.md`. Perbarui `README.md` utama repositori, buat `docs/SYARAT_01_TABEL_RISIKO.md` yang spesifik untuk aplikasi Perpustakaan kita, dan buat `docs/CHECKLIST_LAPORAN_DAN_VIDEO.md`.
