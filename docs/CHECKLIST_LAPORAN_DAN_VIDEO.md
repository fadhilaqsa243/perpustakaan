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

### Prasyarat setiap screenshot

Jalankan dulu di terminal yang sama, lalu pastikan terbaca di gambar:

```bash
whoami; date
```

### Daftar bukti

| # | Syarat | Apa yang difoto | Perintah/pemicu |
| :-: | :-- | :-- | :-- |
| 1 | 1 | Tabel risiko terbuka (PDF/markdown) | — |
| 2 | 2 | Hash password dua user berbeda walau password sama | `sqlite3 database.sqlite "SELECT email, substr(password,1,20) FROM anggota;"` |
| 3 | 2 | Password < 8 karakter ditolak | form `/secure/register` |
| 4 | 3 | Ciphertext `no_telepon` + hasil dekripsi di profil | query DB + `/secure/profil` |
| 5 | 3 | Dua enkripsi nomor sama menghasilkan ciphertext berbeda | `php artisan test --filter=AesGcmTest` |
| 6 | 4 | Browser membuka `https://<ip-vm>/` dengan gembok/detail sertifikat | browser + `curl -kI` |
| 7 | 4 | HTTP 301 ke HTTPS | `curl -kI http://<ip-vm>/` |
| 8 | 5 | `whoami; date` sebagai `admin_app` | SSH ke VM |
| 9 | 5 | Permission `.env` = `-rw------- appsvc www-data` | `ls -l /opt/perpustakaan/.env` |
| 10 | 5 | `sshd -T` menunjukkan `permitrootlogin no`, `maxauthtries 3` | `sudo sshd -T \| grep -Ei 'permitrootlogin\|maxauthtries'` |
| 11 | 6 | `ufw status verbose` | VM |
| 12 | 6 | `nmap -Pn -p 22,80,443 <ip-vm>` dari klien | mesin klien |
| 13 | 7 | Arsip terenkripsi + daftar hash | `ls -l /backup`, `file /backup/*.enc`, `cat /backup/daftar_hash.txt` |
| 14 | 7 | Baris tabel sebelum restore | `sqlite3 ... "SELECT COUNT(*) ..."` |
| 15 | 7 | Data sengaja dihapus | `DELETE FROM peminjaman WHERE id=2;` |
| 16 | 7 | Setelah restore: jumlah kembali + durasi | output `restore.sh` |
| 17 | 8 | `/vuln/buku?q=' OR '1'='1` menampilkan semua buku | browser |
| 18 | 8 | `/secure/buku?q=' OR '1'='1` kosong | browser |
| 19 | 9 | `<script>alert('XSS')</script>` muncul sebagai alert di `/vuln/peminjaman` | browser |
| 20 | 9 | Payload yang sama tampil sebagai teks di `/secure/peminjaman` + header CSP | browser + DevTools Network |
| 21 | 10 | Fadil membuka `/vuln/peminjaman/2` → data Siti tampil | browser |
| 22 | 10 | Fadil membuka `/secure/peminjaman/2` → 403 | browser |
| 23 | 10 | Cookie sesi `HttpOnly`, `Secure`, `SameSite=Lax` | DevTools → Application → Cookies |
| 24 | — | `/vuln/login` → 404 di VM | `curl -k -o /dev/null -w '%{http_code}'` |
| 25 | — | `php artisan test` hijau | terminal |
| 26 | — | `git log --oneline` ≥ 10 commit | terminal |

Simpan nama file konsisten: `bukti-08-sqli-vuln.png`, `bukti-10-idor-403.png`, dst.

---

## 3. Rundown video demo 5 menit

Rekam layar penuh, resolusi ≥720p, suara jelas. Siapkan dua jendela: browser (dua tab: `/vuln` dan `/secure`) + terminal.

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
- [ ] Semua screenshot menyertakan `whoami; date` dan tidak menampilkan secret.
- [ ] Video 5 menit (durasi 4:45–5:15 masih wajar).
- [ ] Repo bersih: `git status` tidak ada `.env`/`*.pem`/`*.key`/`*.sqlite`/`*.enc`.
- [ ] `git ls-files | grep -E "\.env$|\.pem$|\.key$|\.sqlite$|\.enc$"` → kosong.
- [ ] `php artisan test` hijau di mesin pengumpulan.
- [ ] `git log --oneline | wc -l` ≥ 10.
- [ ] Tidak ada remote/push ke repository orang lain; semua commit lokal.
