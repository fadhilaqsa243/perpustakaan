# Panduan Backup Terenkripsi & Uji Restore (Syarat 7)

Semua langkah dijalankan **di VM Ubuntu milik sendiri**. Backup berisi database SQLite + `.env`, dienkripsi AES-256-CBC (PBKDF2) dengan passphrase dari file, dan diverifikasi SHA-256 sebelum restore.

> **Penting:** kehilangan `/root/backup.pass` berarti arsip **tidak bisa** dipulihkan. Simpan salinan passphrase di tempat aman terpisah (password manager / kertas tersegel), bukan di repository.

---

## 1. Persiapan sekali saja

```bash
# sqlite3 diperlukan untuk snapshot konsisten.
sudo apt install -y sqlite3

# Passphrase 48 byte acak. Jangan commit, jangan tulis di laporan.
sudo sh -c 'openssl rand -base64 48 > /root/backup.pass && chmod 600 /root/backup.pass && ls -l /root/backup.pass'

# Folder arsip.
sudo install -d -m 700 /backup
```

Cek isi skrip tidak menyimpan password:

```bash
grep -n "pass" deploy/scripts/backup.sh deploy/scripts/restore.sh
# hanya boleh muncul: -pass file:$PASS_FILE
```

---

## 2. Jalankan backup manual

```bash
cd /opt/perpustakaan
sudo deploy/scripts/backup.sh
```

Keluaran yang diharapkan:

```
[..] 1/6 Snapshot SQLite konsisten (.backup)...
[..] 2/6 Menyiapkan konfigurasi...
[..] 3/6 Membuat arsip tar.gz...
[..] 4/6 Enkripsi AES-256-CBC + PBKDF2...
[..] 5/6 Mencatat SHA-256...
[..] 6/6 Housekeeping (retensi 14 hari)...
[..] Selesai: /backup/perpustakaan_20261205_020000.tar.gz.enc (…K)
```

Verifikasi hasil:

```bash
sudo ls -l /backup
sudo cat /backup/daftar_hash.txt
# Pastikan arsip benar-benar terenkripsi (bukan tar terbaca):
sudo file /backup/perpustakaan_*.tar.gz.enc
# Harapan: "data" / "openssl enc'd data", BUKAN "gzip compressed data"
```

Variabel opsional:

| Variabel | Default | Fungsi |
| :-- | :-- | :-- |
| `APP_DIR` | `/opt/perpustakaan` | lokasi aplikasi & database |
| `BACKUP_DIR` | `/backup` | lokasi arsip |
| `PASS_FILE` | `/root/backup.pass` | passphrase (wajib 600) |
| `RETENTION` | `14` | hapus arsip lebih tua dari N hari |
| `SYNC_TARGET` | kosong | `rsync` otomatis ke host/folder lain |

Contoh salinan ke lokasi terpisah:

```bash
sudo SYNC_TARGET="backup@host-lain:/backup/perpustakaan/" deploy/scripts/backup.sh
# atau manual:
sudo scp /backup/perpustakaan_*.tar.gz.enc user@host-lain:/backup/
```

---

## 3. Jadwalkan dengan cron

```bash
sudo crontab -e
```

Tambahkan (backup 02:00 setiap hari, log ke file):

```cron
0 2 * * * /opt/perpustakaan/deploy/scripts/backup.sh >> /var/log/perpustakaan_backup.log 2>&1
# Salinan harian ke host lain pada 02:30 (opsional, butuh SSH key tanpa passphrase).
30 2 * * * SYNC_TARGET="backup@host-lain:/backup/perpustakaan/" /opt/perpustakaan/deploy/scripts/backup.sh >> /var/log/perpustakaan_backup.log 2>&1
```

Cek jadwal & log:

```bash
sudo crontab -l
sudo tail -n 30 /var/log/perpustakaan_backup.log
```

---

## 4. Uji restore (bukti 3 screenshot)

Skenario: catat jumlah baris → rusak/hapus data uji → restore → jumlah kembali sama.

### Screenshot 1 — jumlah baris sebelum

```bash
DB=/opt/perpustakaan/database/database.sqlite
sudo -u appsvc sqlite3 "$DB" "SELECT 'anggota', COUNT(*) FROM anggota UNION ALL SELECT 'buku', COUNT(*) FROM buku UNION ALL SELECT 'peminjaman', COUNT(*) FROM peminjaman;"
```

Contoh hasil: `anggota|3`, `buku|5`, `peminjaman|2`.

### Screenshot 2 — data dirusak sengaja

```bash
sudo -u appsvc sqlite3 "$DB" "DELETE FROM peminjaman WHERE id = 2;"
sudo -u appsvc sqlite3 "$DB" "SELECT COUNT(*) FROM peminjaman;"   # sekarang 1
```

### Screenshot 3 — restore & verifikasi

```bash
cd /opt/perpustakaan
sudo deploy/scripts/restore.sh          # pilih arsip terbaru, ketik YA
# atau eksplisit:
sudo deploy/scripts/restore.sh /backup/perpustakaan_20261205_020000.tar.gz.enc
```

Skrip menampilkan hash cocok, integrity_check, ringkasan tabel, dan **durasi restore**:

```
Hash cocok.
...
  Mulai   : 2026-12-05 10:00:00
  Selesai : 2026-12-05 10:00:07
  Durasi  : 7 detik
```

Verifikasi akhir:

```bash
sudo -u appsvc sqlite3 "$DB" "SELECT COUNT(*) FROM peminjaman;"   # kembali 2
sudo ls -l /opt/perpustakaan/database/                            # ada database.sqlite.bak-<epoch>
curl -k -o /dev/null -w '%{http_code}\n' https://<ip-vm>/secure/login   # 200
```

### Uji negatif (opsional, nilai tambah)

```bash
# Modifikasi 1 byte arsip -> restore wajib menolak karena hash beda.
sudo cp /backup/perpustakaan_*.tar.gz.enc /tmp/uji.enc
sudo sh -c 'printf "x" >> /tmp/uji.enc'
sudo deploy/scripts/restore.sh /tmp/uji.enc
# Harapan: "Entri hash ... tidak ada" atau "Hash tidak cocok", restore dibatalkan.
```

---

## 5. Isi arsip

```
perpustakaan_<tanggal>.tar.gz.enc
└── (AES-256-CBC, PBKDF2, salt)
    └── backup_<tanggal>.tar.gz
        ├── db_snapshot.sqlite   hasil `sqlite3 .backup` (konsisten saat app berjalan)
        ├── .env                 konfigurasi (tidak ditimpa otomatis saat restore)
        └── uploads/             hanya jika storage/app/public berisi file
```

`.env` tidak dipulihkan default karena kunci (`APP_KEY`, `DATA_ENCRYPTION_KEY`) bisa sudah berubah; gunakan `--with-env` hanya bila memang ingin mengembalikan konfigurasi lama.

---

## 6. Checklist laporan

| Item | Bukti |
| :-- | :-- |
| Skrip backup & restore | `bash -n deploy/scripts/backup.sh`, `bash -n deploy/scripts/restore.sh` |
| Tanpa password hardcoded | `grep` hanya menemukan `-pass file:`; `ls -l /root/backup.pass` = 600 |
| Backup otomatis | `sudo crontab -l`, log cron terisi |
| Enkripsi | `file /backup/*.enc` bukan gzip; `openssl enc -d` butuh passphrase |
| Integritas | baris `daftar_hash.txt` + `sha256sum` cocok |
| Uji restore | 3 screenshot: sebelum / dirusak / sesudah + durasi |

## 7. Troubleshooting

| Gejala | Penyebab | Perbaikan |
| :-- | :-- | :-- |
| `File passphrase ... tidak ada` | belum dibuat | langkah 1 |
| `Permission ... harus 600` | chmod longgar | `sudo chmod 600 /root/backup.pass` |
| `sqlite3: command not found` di cron | PATH cron minimal | skrip memanggil `sqlite3`; pastikan paket terpasang dan cron memakai PATH default (`/usr/bin`) |
| `bad decrypt` | passphrase salah / arsip lain | cocokkan pass file; cek `daftar_hash.txt` |
| Restore menolak "hash tidak cocok" | arsip berubah/rusak | pakai arsip lain yang hash-nya cocok |
| Data lama hilang setelah restore | salah arsip | pulihkan `database.sqlite.bak-<epoch>` |
