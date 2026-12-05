# Script Runner

Dua skrip untuk menyalakan aplikasi saat demo, tanpa mengedit `.env` dan tanpa membuka akses jaringan.

| Script | Mode | Alamat | `ENABLE_VULN_ROUTES` |
| :-- | :-- | :-- | :-- |
| `serve-vuln.sh` / `serve-vuln.bat` | Vulnerable | `http://127.0.0.1:8001` | `true` (hanya proses itu) |
| `serve-secure.sh` | Secure | `http://127.0.0.1:8000` | `false` (hanya proses itu) |

## Kenapa dipisah?

Versi `/vuln/*` mengandung SQL Injection, XSS, IDOR, dan password plaintext. Versi itu **hanya** boleh hidup di loopback saat demo. Skrip:

- Mengunci host ke `127.0.0.1` — argumen `--host`, `0.0.0.0`, atau IP lain ditolak.
- Menyalakan/mematikan route vulnerable lewat **environment proses**, bukan dengan mengubah `.env`.
- Menjalankan `php artisan config:clear` agar config cache tidak menimpa nilai env proses.
- Memverifikasi hasil start otomatis (`/vuln/test` 200 untuk vulnerable, 404 untuk secure) dan `/secure/login` 200.
- Menolak start jika port sudah dipakai proses lain.

Laravel memakai dotenv *immutable*: environment proses menang atas isi `.env`, sehingga nilai di `.env` tetap utuh setelah skrip berhenti.

## Pemakaian

Linux / macOS / Git Bash:

```bash
bash scripts/serve-vuln.sh
# terminal lain:
curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8001/vuln/test   # 200
```

Windows CMD:

```bat
scripts\serve-vuln.bat
```

Hentikan dengan `Ctrl+C` (Linux/Git Bash) atau tombol apa saja setelah verifikasi (CMD). Jika proses tersisa:

```bash
# Linux/Git Bash
netstat -ano | grep 8001
kill <pid>

# Windows
netstat -ano | findstr :8001
taskkill /PID <pid> /T /F
```

## Membuktikan `.env` tidak berubah

```bash
md5sum .env            # sebelum
bash scripts/serve-vuln.sh
# Ctrl+C
md5sum .env            # sesudah: sama
git diff -- .env       # kosong (jika .env sempat ter-track; normalnya di-ignore)
```

## Membuktikan hanya loopback

```bash
netstat -ano | grep 8001
# Harapan: 127.0.0.1:8001  (BUKAN 0.0.0.0:8001)
```

Dari mesin lain di jaringan, `curl http://<ip-host>:8001/` harus gagal konek.

## Script bukti (screenshot)

Untuk pengambilan bukti tugas ada script terpisah di `scripts/bukti/` (nmap sebelum/sesudah UFW, jumlah DB sebelum/sesudah hapus, restore, dan tampilan DB ter-hash). Lihat `scripts/bukti/README.md`.

## Batasan

- Skrip ini untuk **lokal**. Jangan menambahkan opsi `--host=0.0.0.0`, jangan membuka firewall, jangan menjalankannya di server publik.
- Di VM/server, `ENABLE_VULN_ROUTES` wajib `false` (lihat `deploy/INFRASTRUCTURE_GUIDE.md`).
- Mode secure di port 8000 hanya menyediakan `/secure/*`; `/vuln/*` mengembalikan 404.
- Jika port 8000/8001 dipakai, hentikan proses lama dulu — skrip tidak akan menimpa server yang sudah berjalan.

## Troubleshooting

| Gejala | Penyebab | Perbaikan |
| :-- | :-- | :-- |
| `port 8001 sudah dipakai` | server lama masih hidup | `netstat -ano \| grep 8001`, hentikan pid-nya |
| `/vuln/login` 404 padahal pakai `serve-vuln.sh` | `config:clear` gagal / `.env` di-cache | jalankan `php artisan config:clear` manual, cek `bootstrap/cache/config.php` |
| `/vuln/login` tetap 404 dari mesin lain | middleware `vuln.only` menolak non-loopback | memang disengaja; akses hanya dari mesin yang sama |
| CMD: `php tidak ditemukan` | PHP tidak di PATH | pakai Laragon/XAMPP shell atau tambahkan PHP ke PATH |
