# Script Bukti (Pendek)

Satu perintah per bukti. Jalankan dari root project.

| Bukti | Perintah | Dari |
| :-- | :-- | :-- |
| nmap sebelum/sesudah UFW | `scripts\bukti\nmap.bat <ip-vm>` | Windows CMD |
| DB sebelum dihapus | `sudo bash scripts/bukti/db-sebelum.sh` | Linux VM |
| DB sesudah dihapus | `sudo bash scripts/bukti/db-hapus.sh` | Linux VM |
| DB sesudah restore | `sudo bash scripts/bukti/db-restore.sh` | Linux VM |
| DB ter-hash (akhir) | `sudo bash scripts/bukti/db-lihat.sh` | Linux VM |

`nmap.bat` memindai `22,80,443` plus port umum lain: sebelum UFW hasilnya `closed`, sesudah UFW `filtered` (selain 22/80/443 yang diizinkan).

Script DB memakai `database/database.sqlite` di root project; beri path lain sebagai argumen bila perlu. `db-restore.sh` memanggil `deploy/scripts/restore.sh` (butuh `/backup` + `/root/backup.pass`).
