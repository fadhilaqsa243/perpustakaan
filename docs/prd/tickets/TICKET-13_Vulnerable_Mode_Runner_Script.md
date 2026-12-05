# TICKET-13: Script Runner Mode Vulnerable (Localhost-Only)

- **Dependensi:** `TICKET-01`, `TICKET-03`
- **Syarat Terkait:** Aturan Wajib (versi rentan hanya di localhost) & kelancaran demo Syarat 8, 9, 10
- **Saran Commit Message:** `chore(scripts): add localhost-only runner for vulnerable mode`

## 1. Tujuan
Menyediakan satu perintah untuk menyalakan aplikasi dalam **mode vulnerable** tanpa mengubah `.env` secara permanen, dan tanpa risiko terbuka ke jaringan lain. Script wajib memaksa `ENABLE_VULN_ROUTES=true` hanya untuk proses server tersebut, bind ke `127.0.0.1`, dan memakai port terpisah dari mode secure.

## 2. Ruang Lingkup & File yang Dibuat/Diubah
- `scripts/serve-vuln.sh` (Linux/macOS/Git Bash)
- `scripts/serve-vuln.bat` (Windows CMD)
- `scripts/README.md` (cara pakai + batasan keamanan)

## 3. Spesifikasi Teknis
1. **Perilaku script:**
   - Menjalankan `php artisan serve --host=127.0.0.1 --port=8001`.
   - Menyetel `ENABLE_VULN_ROUTES=true` **hanya sebagai environment process** (contoh: `ENABLE_VULN_ROUTES=true php artisan serve ...`), bukan dengan mengedit `.env`.
   - Menolak berjalan jika `--host` bukan loopback; hardcode `127.0.0.1`.
   - Membersihkan config cache sebelum start (`php artisan config:clear`) agar env process benar-benar terbaca.
2. **Penjagaan (fail-closed):**
   - Script menolak jalan jika argumen tambahan berisi `0.0.0.0` atau IP non-loopback.
   - Cetak peringatan jelas: `MODE VULNERABLE — HANYA UNTUK LOCALHOST. JANGAN diekspos ke jaringan/internet.`
   - Verifikasi pasca-start: `curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8001/vuln/test` harus `200`, dan `http://127.0.0.1:8001/secure/login` harus `200`.
3. **(`scripts/serve-secure.sh`, opsional):** jalankan mode aman di port `8000` dengan `ENABLE_VULN_ROUTES=false` dan pastikan `/vuln/test` mengembalikan `404`.
4. **Jangan** membuat script yang memakai `--host=0.0.0.0`, `php -S 0.0.0.0`, atau membuka firewall.

## 4. Kriteria Penerimaan (Acceptance Criteria)
- [x] `bash scripts/serve-vuln.sh` menyalakan server di `http://127.0.0.1:8001` dan `/vuln/login` dapat diakses.
- [x] `.env` **tidak berubah** setelah script dijalankan (tetap `ENABLE_VULN_ROUTES` sesuai nilai awal).
- [x] Server hanya listen di loopback (`netstat -ano | grep 8001` menunjukkan `127.0.0.1:8001`, bukan `0.0.0.0:8001`).
- [x] `scripts/serve-vuln.bat` berfungsi sama di Windows CMD.
- [x] Mode secure (port 8000, `ENABLE_VULN_ROUTES=false`) tetap mengembalikan `404` untuk `/vuln/*`.

## 5. Langkah Verifikasi
```bash
bash scripts/serve-vuln.sh
netstat -ano | grep 8001
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8001/vuln/test
git diff -- .env   # harus kosong
```

## 6. Prompt Siap Pakai untuk AI Agent
> Kerjakan `tickets/TICKET-13_Vulnerable_Mode_Runner_Script.md` sesuai `02_AI_AGENT_INSTRUCTIONS.md`. Buat `scripts/serve-vuln.sh` dan `scripts/serve-vuln.bat` yang menyalakan `/vuln/*` hanya di `127.0.0.1:8001` dengan `ENABLE_VULN_ROUTES=true` sebagai environment process (tanpa mengubah `.env`), disertai verifikasi otomatis dan peringatan keamanan.
