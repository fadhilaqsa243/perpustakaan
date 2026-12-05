# TICKET-11: Skrip Backup Terenkripsi, Cronjob, & Uji Restore

- **Dependensi:** `TICKET-10`
- **Syarat Terkait:** Syarat 7 (Backup Otomatis dan Uji Restore)
- **Saran Commit Message:** `ops: add encrypted backup script, restore script, and cron setup`

## 1. Tujuan
Menyediakan skrip backup otomatis terenkripsi untuk database SQLite dan konfigurasi aplikasi, pencatatan hash SHA-256, konfigurasi `cron`, serta skrip uji restore untuk membuktikan pemulihan data.

## 2. Ruang Lingkup & File yang Dibuat/Diubah
- `deploy/scripts/backup.sh`
- `deploy/scripts/restore.sh`
- `deploy/BACKUP_RESTORE_GUIDE.md`

## 3. Spesifikasi Teknis
1. **`deploy/scripts/backup.sh`:**
   - Gunakan `sqlite3 /opt/perpustakaan/database/database.sqlite ".backup '/tmp/db_snapshot.sqlite'"` agar backup SQLite konsisten tanpa korup saat aplikasi aktif.
   - Arsipkan `/tmp/db_snapshot.sqlite` dan konfigurasi (`.env` / folder unggahan jika ada) ke `/tmp/backup_$TGL.tar.gz`.
   - Enkripsi dengan OpenSSL:
     ```bash
     openssl enc -aes-256-cbc -pbkdf2 -salt -in /tmp/backup_$TGL.tar.gz        -out /backup/perpustakaan_$TGL.tar.gz.enc -pass file:/root/backup.pass
     ```
   - Catat hash: `sha256sum /backup/perpustakaan_$TGL.tar.gz.enc >> /backup/daftar_hash.txt`.
   - Hapus file sementara di `/tmp`.
   - Sertakan contoh sinkronisasi ke lokasi terpisah (`scp`/`rsync` ke host/VM lain atau folder mount eksternal).
2. **`deploy/scripts/restore.sh`:**
   - Terima argumen path file `.tar.gz.enc`.
   - Verifikasi hash terhadap `/backup/daftar_hash.txt`.
   - Catat waktu mulai & selesai (untuk laporan durasi restore).
   - Dekripsi dengan `openssl enc -d -aes-256-cbc -pbkdf2`, ekstrak, dan pulihkan `database.sqlite` dengan ownership `appsvc:www-data`.
3. **Panduan Uji Restore (`BACKUP_RESTORE_GUIDE.md`):**
   - Contoh entri `crontab -e`: `0 2 * * * /opt/perpustakaan/deploy/scripts/backup.sh`
   - Langkah uji 3 screenshot: (1) Hitung baris data awal, (2) Hapus sebagian data uji di SQLite, (3) Jalankan `restore.sh` dan verifikasi jumlah baris kembali sama.

## 4. Kriteria Penerimaan (Acceptance Criteria)
- [ ] `backup.sh` dan `restore.sh` lolos cek sintaks (`bash -n`).
- [ ] Tidak ada password backup yang di-hardcode di dalam skrip (membaca dari `/root/backup.pass` dengan `chmod 600`).

## 5. Langkah Verifikasi
```bash
bash -n deploy/scripts/backup.sh
bash -n deploy/scripts/restore.sh
```

## 6. Prompt Siap Pakai untuk AI Agent
> Kerjakan `tickets/TICKET-11_Encrypted_Backup_Cron_and_Restore_Test.md`. Buat `deploy/scripts/backup.sh` (pakai sqlite3 .backup + openssl aes-256-cbc pbkdf2 + sha256sum), `deploy/scripts/restore.sh`, dan `deploy/BACKUP_RESTORE_GUIDE.md`.
