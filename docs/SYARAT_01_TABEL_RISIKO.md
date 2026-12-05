# Syarat 1 — Tabel Risiko Aplikasi Perpustakaan Mini

Lingkup: satu aplikasi Laravel 12 + SQLite, dua mode (`/vuln` dan `/secure`), dijalankan di VM Ubuntu lokal. Skala penilaian memakai **Kemungkinan × Dampak** (1–5). Nilai 1–6 = Rendah, 8–12 = Sedang, 15–25 = Tinggi.

## 1. Identifikasi aset

| # | Aset | Lokasi | Isi sensitif |
| :-- | :-- | :-- | :-- |
| A1 | Database SQLite | `database/database.sqlite` | tabel `anggota` (email, password, `no_telepon`), `buku`, `peminjaman` (catatan) |
| A2 | File konfigurasi rahasia | `.env` di root aplikasi | `APP_KEY`, `DATA_ENCRYPTION_KEY` (kunci AES-256-GCM), kredensial sesi |
| A3 | Server VM & layanan jaringan | VM Ubuntu, `sshd`, `nginx`, PHP-FPM | akses shell, konfigurasi TLS, seluruh trafik aplikasi |
| A4 | Berkas backup | `/backup/perpustakaan_*.tar.gz.enc`, `/root/backup.pass` | salinan database + `.env` terenkripsi, passphrase |
| A5 | Kode aplikasi | `app/Http/Controllers/{Vuln,Secure}`, `resources/views`, repo Git | logika bisnis, pola celah yang disengaja, riwayat perubahan |

## 2. Tabel risiko (CIA)

| ID | Aset | Ancaman / skenario | C | I | A | K | D | Skor | Tingkat | Kontrol saat ini | Rujukan syarat |
| :-- | :-- | :-- | :-: | :-: | :-: | :-: | :-: | :-: | :-- | :-- | :-- |
| R1 | A1 | SQL Injection pada login/pencarian `/vuln` membocorkan seluruh tabel `anggota` (termasuk nomor telepon) | ✔ | – | – | 4 | 5 | 20 | **Tinggi** | Prepared statement/Eloquent binding di `/secure`; `/vuln` hanya localhost | Syarat 8 |
| R2 | A1 | Password tersimpan plaintext sehingga satu kebocoran database langsung memberi kredensial | ✔ | – | – | 4 | 5 | 20 | **Tinggi** | bcrypt + salt unik; password minimal 8 karakter | Syarat 2 |
| R3 | A1 | Nomor telepon terbaca langsung dari file SQLite atau halaman detail | ✔ | – | – | 3 | 5 | 15 | **Tinggi** | AES-256-GCM + nonce acak, dekripsi hanya pemilik/admin | Syarat 3 |
| R4 | A1 | IDOR: anggota membuka `/peminjaman/{id}` milik orang lain | ✔ | – | – | 4 | 4 | 16 | **Tinggi** | `PeminjamanPolicy` cek kepemilikan sisi server → 403 | Syarat 10 |
| R5 | A1 | XSS tersimpan di kolom `catatan` mencuri sesi admin | ✔ | ✔ | – | 3 | 4 | 12 | Sedang | Blade auto-escape + CSP `script-src 'self'` | Syarat 9 |
| R6 | A2 | `.env` bocor/ter-commit → `DATA_ENCRYPTION_KEY` membuka semua nomor telepon | ✔ | – | – | 3 | 5 | 15 | **Tinggi** | `.gitignore`, `.env` 600 milik `appsvc`, hanya placeholder di `.env.example` | Syarat 3, 5 |
| R7 | A2 | Kunci hilang/tertimpa → data terenkripsi tidak bisa dibaca | – | ✔ | ✔ | 2 | 5 | 10 | Sedang | Kunci disimpan di `.env` 600; backup menyertakan `.env` terenkripsi | Syarat 7 |
| R8 | A3 | SSH brute force / login root jarak jauh | ✔ | – | – | 3 | 5 | 15 | **Tinggi** | `PermitRootLogin no`, `MaxAuthTries 3`, user `admin_app`/`appsvc` | Syarat 5 |
| R9 | A3 | `/vuln/*` terekspos ke jaringan sehingga celah dapat dieksploitasi pihak lain | ✔ | ✔ | – | 3 | 5 | 15 | **Tinggi** | `ENABLE_VULN_ROUTES=false` di VM + middleware `vuln.only` (localhost) | Syarat 4, 8–10 |
| R10 | A3 | Port terbuka (22 ke semua host, port lain) memperluas permukaan serangan | – | ✔ | ✔ | 3 | 4 | 12 | Sedang | UFW default deny, 22 hanya dari IP klien, 443 dibuka | Syarat 6 |
| R11 | A3 | Trafik HTTP tanpa TLS disadap di jaringan lokal (cookie/sesi) | ✔ | ✔ | – | 3 | 4 | 12 | Sedang | Nginx redirect 301 → HTTPS, TLS 1.2/1.3, cookie `Secure` | Syarat 4, 10 |
| R12 | A4 | Backup rusak/termodifikasi sehingga restore gagal | – | ✔ | ✔ | 2 | 5 | 10 | Sedang | SHA-256 dicatat, divertifikasi sebelum restore, `integrity_check` SQLite | Syarat 7 |
| R13 | A4 | Backup hanya di satu disk → hilang saat disk/VM rusak | – | – | ✔ | 3 | 5 | 15 | **Tinggi** | Retensi + opsi `rsync` ke host/folder terpisah | Syarat 7 |
| R14 | A4 | Passphrase backup hilang → arsip tidak dapat dibuka | – | – | ✔ | 2 | 5 | 10 | Sedang | `backup.pass` 600, salinan di tempat aman terpisah | Syarat 7 |
| R15 | A5 | Kode/riwayat Git memuat `.env`, `*.pem`, `*.key`, database | ✔ | – | – | 2 | 5 | 10 | Sedang | `.gitignore` diperketat + pemeriksaan `git ls-files` | Syarat 5 |
| R16 | A5 | Perubahan kode tanpa review melemahkan `/secure` demi kompatibilitas `/vuln` | – | ✔ | – | 3 | 3 | 9 | Sedang | Pemisahan controller/middleware per mode, aturan AGENTS.md, test regresi | Syarat 2–10 |
| R17 | A1 | Aplikasi menulis data saat backup berjalan → file database korup | – | ✔ | ✔ | 2 | 4 | 8 | Sedang | `sqlite3 .backup` (snapshot konsisten) + `PRAGMA integrity_check` | Syarat 7 |

Keterangan kolom: **C** Confidentiality, **I** Integrity, **A** Availability, **K** Kemungkinan (1–5), **D** Dampak (1–5).

## 3. Kontrol korektif

| Kontrol | Aset yang dipulihkan | Cara kerja |
| :-- | :-- | :-- |
| Backup harian terenkripsi + uji restore (Syarat 7) | A1, A2 | `backup.sh` membuat snapshot konsisten, mengenkripsi AES-256-CBC, mencatat SHA-256; `restore.sh` memverifikasi hash, cek integritas, menyimpan database lama sebelum menimpa |
| Uji restore berkala | A1, A4 | 3 bukti screenshot: jumlah baris sebelum, data dirusak, jumlah baris kembali setelah restore |
| Rotasi & salinan luar mesin | A4 | retensi 14 hari + `rsync` ke host/folder terpisah |
| Regenerasi kunci jika dicurigai bocor | A1, A2 | ganti `DATA_ENCRYPTION_KEY`, enkripsi ulang kolom `no_telepon`, invalidasi sesi |

Kontrol preventif ada pada Syarat 2–10 (hash password, enkripsi, binding query, escape output, policy kepemilikan, sesi aman, HTTPS, hardening, firewall). Syarat 7 berperan sebagai jaring terakhir ketika pencegahan gagal.

## 4. Risiko tertinggi dan alasannya

Risiko tertinggi pada aplikasi ini adalah **kebocoran database SQLite bersama kunci `DATA_ENCRYPTION_KEY`** (R1, R2, R3, R6). Ketiga pengendalian utama — password ter-hash, nomor telepon terenkripsi, dan query berparameter — semuanya melindungi isi aset yang sama; bila penyerang memperoleh file database dan file `.env`, seluruh Confidentiality runtuh sekaligus: password dapat di-crack offline, nomor telepon dapat didekripsi, dan data peminjaman terbaca utuh. Skor 20 muncul karena kemungkinan tinggi (celah SQLi sengaja ada di `/vuln`, backup dan `.env` berada di mesin yang sama) bertemu dampak maksimal (data pribadi seluruh anggota). Karena itu prioritas mitigasi adalah memastikan `/vuln` tidak pernah aktif di VM (`ENABLE_VULN_ROUTES=false`), `.env` berpermission 600 dan tidak masuk Git, lalu memastikan backup terenkripsi serta passphrase-nya disimpan terpisah dari database.
