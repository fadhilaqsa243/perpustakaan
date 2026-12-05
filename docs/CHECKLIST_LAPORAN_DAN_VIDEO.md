# Checklist Laporan PDF & Video Demo (5 Menit)

Dokumen kerja untuk pengumpulan tugas. Isi dulu, baru ekspor laporan.

---

## 1. Struktur laporan PDF (±6 halaman)

| Halaman | Isi | Sumber |
| :-- | :-- | :-- |
| 1 | Halaman judul: nama, NIM, kelas, judul tugas, tanggal | — |
| 2 | Syarat 1: tabel risiko 5 aset + risiko tertinggi | `docs/SYARAT_01_TABEL_RISIKO.md` |
| 3 | Syarat 2 & 3: hash password, AES-256-GCM (bukti hash beda, ciphertext beda) | output `php artisan test`, screenshot DB |
| 4 | Syarat 4, 5, 6: HTTPS, hardening, UFW | `deploy/INFRASTRUCTURE_GUIDE.md` + screenshot |
| 5 | Syarat 7: backup terenkripsi + 3 bukti uji restore | `deploy/BACKUP_RESTORE_GUIDE.md` |
| 6 | Syarat 8, 9, 10: before vs after (screenshot `/vuln` vs `/secure`) + daftar commit | browser + `git log` |

Tambahan wajib di akhir: **deklarasi bantuan** (bagian 4) dan lampiran bukti `whoami; date`.

---

## 2. Tangkapan layar wajib

**Semua bukti diambil dari terminal Linux** — output perintah, bukan tampilan browser. Perintah lengkap (variabel `S`/`V`, cookie jar, fungsi `login`) ada di `docs/SETUP_LINUX.md` pada fase yang sesuai.

### Prasyarat setiap screenshot

Jalankan dulu di terminal yang sama, lalu pastikan terbaca di gambar:

```bash
whoami; date
```

### Daftar bukti

| # | Syarat | Apa yang terlihat di terminal | Perintah |
| :-: | :-- | :-- | :-- |
| 1 | 1 | Tabel risiko (markdown) | `less docs/SYARAT_01_TABEL_RISIKO.md` |
| 2 | 2 | 3 hash bcrypt berbeda | `sqlite3 database/database.sqlite "SELECT email, substr(password,1,29) FROM anggota;"` |
| 3 | 2 | Password < 8 ditolak | `curl ... /secure/register` → `grep -o 'at least 8 characters'` |
| 4 | 3 | Ciphertext DB + nomor terdekripsi | `sqlite3 ... no_telepon` lalu `curl -b /tmp/fadil.jar .../secure/profil` |
| 5 | 3 | Dua enkripsi nomor sama ≠ ciphertext | `php artisan test --filter=AesGcm` |
| 6 | 4 | Sertifikat TLS + respons HTTPS | `openssl s_client ... -connect <ip>:443`, `curl -kI https://<ip>/` |
| 7 | 4 | HTTP 301 ke HTTPS | `curl -sI http://<ip>/` |
| 8 | 5 | `whoami; date` = `admin_app` | SSH ke VM |
| 9 | 5 | Permission `.env` = `-rw------- appsvc www-data` | `sudo ls -l /opt/perpustakaan/.env` |
| 10 | 5 | `permitrootlogin no`, `maxauthtries 3` | `sudo sshd -T \| grep -Ei 'permitrootlogin\|maxauthtries'` |
| 11 | 6 | `ufw status verbose` | VM |
| 12 | 6 | Port 22/80/443 dari klien | `nmap -Pn -p 22,80,443 <ip-vm>` (terminal klien) |
| 13 | 7 | Arsip `.enc` + daftar hash | `ls -l /backup`, `file /backup/*.enc`, `cat /backup/daftar_hash.txt` |
| 14 | 7 | Jumlah baris sebelum restore | `sqlite3 ... "SELECT COUNT(*) FROM peminjaman;"` → `2` |
| 15 | 7 | Data sengaja dihapus | `DELETE FROM peminjaman WHERE id=2;` → `1` |
| 16 | 7 | Setelah restore: jumlah + durasi | output `restore.sh` → `2` |
| 17 | 8 | SQLi pencarian: `5` buku di vuln | `curl -b jar ".../vuln/buku?q=' OR '1'='1" \| grep -c 'BK-00'` |
| 18 | 8 | Pencarian sama: `0` di secure | `curl -b jar ".../secure/buku?q=' OR '1'='1" \| grep -c 'BK-00'` |
| 19 | 9 | Payload mentah `1` di vuln | `curl -b jar .../vuln/peminjaman \| grep -cF "<script>alert('XSS')</script>"` |
| 20 | 9 | `0` mentah + `1` escape + header CSP | `curl -b jar .../secure/peminjaman` + `curl -D -` |
| 21 | 10 | Fadil → `/vuln/peminjaman/2` = `200` + `Siti Rahma` | `curl -o /dev/null -w '%{http_code}' -b jar ...` |
| 22 | 10 | Fadil → `/secure/peminjaman/2` = `403`; admin = `200` | `curl -o /dev/null -w '%{http_code}' -b jar ...` |
| 23 | 10 | `HttpOnly`, `Secure`, `SameSite=Lax` | `curl -sk -D - https://<ip>/secure/login \| tr ';' '\n' \| grep -Ei ...` |
| 24 | — | `/vuln/login` = 404, `/secure/login` = 200 | `curl -k -o /dev/null -w '%{http_code}'` |
| 25 | — | `Tests: ... passed` | `php artisan test` |
| 26 | — | commit ≥ 10 + `AMAN` | `git log --oneline \| wc -l`, `git ls-files \| grep ...` |

Simpan nama file konsisten: `bukti-08-sqli-cari-vuln.png`, `bukti-10-idor-secure-403.png`, dst.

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
- [ ] Semua screenshot = perintah + output terminal Linux (bukan browser), menyertakan `whoami; date`, tanpa secret.
- [ ] Video 5 menit (durasi 4:45–5:15 masih wajar).
- [ ] Repo bersih: `git status` tidak ada `.env`/`*.pem`/`*.key`/`*.sqlite`/`*.enc`.
- [ ] `git ls-files | grep -E "\.env$|\.pem$|\.key$|\.sqlite$|\.enc$"` → kosong.
- [ ] `php artisan test` hijau di mesin pengumpulan.
- [ ] `git log --oneline | wc -l` ≥ 10.
- [ ] Tidak ada remote/push ke repository orang lain; semua commit lokal.
