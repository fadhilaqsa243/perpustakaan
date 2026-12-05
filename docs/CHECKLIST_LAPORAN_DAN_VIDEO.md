# Checklist Laporan PDF & Video Demo (5 Menit)

Dokumen kerja untuk pengumpulan tugas. Isi dulu, baru ekspor laporan.

---

## 1. Struktur laporan PDF (±6 halaman)

| Halaman | Isi | Sumber |
| :-- | :-- | :-- |
| 1 | Halaman judul: nama, NIM, kelas, judul tugas, tanggal | — |
| 2 | Syarat 1: tabel risiko 5 aset + risiko tertinggi | `docs/SYARAT_01_TABEL_RISIKO.md` |
| 3 | Syarat 2 & 3: hash password, AES-256-GCM (bukti hash beda, ciphertext beda) | output `php artisan test`, `bukti-db-hash.png` |
| 4 | Syarat 4, 5, 6: HTTPS, hardening, UFW | `deploy/INFRASTRUCTURE_GUIDE.md` + `bukti-nmap-*.png` |
| 5 | Syarat 7: backup terenkripsi + 3 bukti uji restore | `deploy/BACKUP_RESTORE_GUIDE.md` + `bukti-db-*.png` |
| 6 | Syarat 8, 9, 10: before vs after (demo `/vuln` vs `/secure`) + daftar commit | `docs/SETUP_LINUX.md` FASE 7 + `git log` |

Tambahan wajib di akhir: **deklarasi bantuan** (bagian 4) dan lampiran bukti `whoami; date`.

---

## 2. Tangkapan layar (6 titik)

Hanya **6 screenshot**, semuanya output terminal. Detail langkah ada di `docs/SETUP_LINUX.md`.

| # | Bukti | Dari | Perintah | File |
| :-: | :-- | :-- | :-- | :-- |
| 1 | nmap **sebelum** UFW | Windows CMD | `scripts\bukti\nmap.bat <ip-vm>` | `bukti-nmap-sebelum.png` |
| 2 | nmap **sesudah** UFW | Windows CMD | `scripts\bukti\nmap.bat <ip-vm>` | `bukti-nmap-sesudah.png` |
| 3 | DB sebelum dihapus | Linux VM | `sudo bash scripts/bukti/db-sebelum.sh` | `bukti-db-sebelum.png` |
| 4 | DB sesudah dihapus | Linux VM | `sudo bash scripts/bukti/db-hapus.sh` | `bukti-db-sesudah-hapus.png` |
| 5 | DB sesudah restore | Linux VM | `sudo bash scripts/bukti/db-restore.sh` | `bukti-db-restore.png` |
| 6 | DB ter-hash (paling akhir) | Linux VM | `sudo bash scripts/bukti/db-lihat.sh` | `bukti-db-hash.png` |

Script mencetak `whoami; date` sendiri. Jangan tampilkan `APP_KEY`/`DATA_ENCRYPTION_KEY`/`backup.pass`.

---

## 3. Rundown video demo 5 menit

Rekam layar penuh, resolusi ≥720p, suara jelas. Siapkan satu terminal Linux — jalankan perintah bukti yang sama seperti di `docs/SETUP_LINUX.md`; browser boleh dipakai sebagai pendamping bila VM punya desktop.

| Waktu | Segmen | Isi |
| :-- | :-- | :-- |
| **0:00–0:30** | Pembuka | Perkenalkan diri (nama/NIM), judul tugas, jelaskan singkat: satu aplikasi dua mode, `/vuln` sengaja rentan, `/secure` aman, semua di localhost/VM sendiri. Tunjukkan halaman beranda + banner mode. |
| **0:30–1:30** | Syarat 2 & 3 | Login `/secure`. Tunjukkan hash password di SQLite (bukan plaintext, dua hash beda). Tunjukkan `no_telepon` terenkripsi di DB, lalu tampil terdekripsi hanya di profil. Sebut AES-256-GCM + nonce acak. |
| **1:30–3:15** | Syarat 8, 9, 10 (before → after) | (a) SQLi login `' OR '1'='1' --` di `/vuln` → masuk; ulangi di `/secure` → gagal. (b) Pencarian payload sama: `/vuln` bocor semua, `/secure` kosong. (c) Isi catatan `<script>alert('XSS')</script>`, buka `/vuln/peminjaman` → alert; `/secure` → teks biasa. (d) Login Fadil, buka `/vuln/peminjaman/2` → data Siti; `/secure/peminjaman/2` → 403. |
| **3:15–4:30** | Syarat 4, 5, 6, 7 | VM: `whoami; date` (admin_app), `ls -l .env`, `sshd -T`, `ufw status verbose`, `nmap` dari klien, buka `https://<ip>` (gembok). Lalu `backup.sh` → `file *.enc` (bukan gzip) → hapus 1 baris → `restore.sh` → jumlah baris kembali + durasi. Tunjukkan `/vuln/login` = 404 di VM. |
| **4:30–5:00** | Penutup | `php artisan test` hijau, `git log --oneline` (≥10 commit), ringkas kesimpulan: celah terbukti dieksploitasi di `/vuln`, kontrol terbukti menahan di `/secure`. Ucapkan terima kasih. |

### Tips rekaman

- Latihan sekali tanpa rekam agar tidak ada dead air.
- Siapkan payload di catatan agar tidak salah ketik.
- Matikan notifikasi; sembunyikan bookmark pribadi.
- Jangan tampilkan `.env` penuh (tutup nilai `APP_KEY`/`DATA_ENCRYPTION_KEY`); cukup permission-nya.
- Jika waktu mepet, prioritaskan segmen 1:30–3:15 (inti before vs after).

---

## 4. Template deklarasi bantuan

Tempel di laporan (sesuaikan):

| Jenis bantuan | Digunakan? | Rincian |
| :-- | :-- | :-- |
| AI (ChatGPT/Claude/Copilot/lainnya) | Ya / Tidak | Alat: …; dipakai untuk: …; bagian yang diverifikasi sendiri: … |
| Teman/rekan | Ya / Tidak | Nama/NIM: …; bantuan: … |
| Sumber daring (dokumentasi, artikel) | Ya / Tidak | URL: …; bagian yang diadaptasi: … |
| Kode dari tugas lain | Tidak | — |

Pernyataan: *Saya mengerjakan tugas ini sesuai aturan yang berlaku, memahami seluruh kode yang dikumpulkan, dan siap menjelaskannya bila diminta.*

Nama: … · NIM: … · Tanggal: …

---

## 5. Checklist akhir sebelum kumpul

- [ ] Laporan PDF 6 halaman + deklarasi + lampiran bukti.
- [ ] Semua screenshot = 6 titik di bagian 2 (nmap sebelum/sesudah dari Windows; 3 bukti DB + DB ter-hash dari Linux), tanpa secret.
- [ ] Video 5 menit (durasi 4:45–5:15 masih wajar).
- [ ] Repo bersih: `git status` tidak ada `.env`/`*.pem`/`*.key`/`*.sqlite`/`*.enc`.
- [ ] `git ls-files | grep -E "\.env$|\.pem$|\.key$|\.sqlite$|\.enc$"` → kosong.
- [ ] `php artisan test` hijau di mesin pengumpulan.
- [ ] `git log --oneline | wc -l` ≥ 10.
- [ ] Tidak ada remote/push ke repository orang lain; semua commit lokal.
