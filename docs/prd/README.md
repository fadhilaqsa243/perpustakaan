# Paket PRD & Ticket Eksekusi AI Agent
**Project:** Sistem Informasi Perpustakaan Mini (Dual-Mode: Vulnerable & Secure)  
**Mata Kuliah:** Keamanan Sistem Komputer (Pengganti UTS)  
**NIM:** 61 (Digit terakhir `1` -> Tema: **Perpustakaan**)  
**Tech Stack:** Laravel (PHP 8.2+), SQLite, Blade, Nginx, Ubuntu LTS  

---

## Isi Paket File Ini
1. `01_PRD_Perpustakaan_Laravel_DualMode.md` — Product Requirements Document (PRD) lengkap yang mencakup arsitektur, skema database, spesifikasi fungsional, dan pemetaan 10 syarat keamanan.
2. `02_AI_AGENT_INSTRUCTIONS.md` — Aturan main (system rules) untuk AI Coding Agent (Cursor, Windsurf, Claude Code, Cline, dll.) agar konsisten dan aman saat menulis kode.
3. `TICKET_TRACKER.md` — Daftar pantau progres seluruh 12 ticket.
4. `tickets/TICKET-01` s.d. `tickets/TICKET-13` — Ticket pengerjaan berurutan yang dirancang untuk dieksekusi sedikit demi sedikit oleh AI Agent. (`TICKET-13` = script runner mode vulnerable, localhost-only.)

---

## Cara Menggunakan Paket Ini dengan AI Coding Agent
1. Buat folder project Laravel baru dan ekstrak seluruh isi folder ini ke dalam direktori `docs/` di dalam project Anda (misal: `docs/prd/`).
2. Salin isi `02_AI_AGENT_INSTRUCTIONS.md` ke file aturan agent Anda (seperti `.cursorrules`, `CLAUDE.md`, atau `AGENTS.md`).
3. Mulai dari `TICKET-01`. Berikan prompt yang tersedia di bagian bawah setiap file ticket kepada AI Agent.
4. Setelah AI Agent selesai mengerjakan satu ticket:
   - Jalankan langkah verifikasi (**Verification Steps**) di terminal/browser.
   - Lakukan `git commit` sesuai pesan commit yang disarankan (minimal 10 commit bertahap untuk memenuhi syarat pengumpulan).
   - Centang status ticket di `TICKET_TRACKER.md`, lalu lanjut ke ticket berikutnya.

---

## Peringatan Aturan Wajib Tugas
- Semua pengujian serangan (SQLi, XSS, IDOR, `nmap`) **hanya boleh dilakukan di localhost / VM milik sendiri**.
- Versi rentan (`/vuln/*`) hanya boleh dijalankan di `localhost` dan **tidak boleh diunggah ke internet publik**.
- **Jangan pernah** meng-commit file `.env`, kunci privat (`key.pem`), password backup, atau database berisi data nyata ke repositori Git.
