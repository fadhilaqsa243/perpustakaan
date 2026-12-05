<?php

namespace Database\Seeders;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Peminjaman;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan ID: Admin=1, Budi=2, Siti=3 (selaras TICKET-03: Budi id=2, IDOR target peminjaman/2 milik Siti).
        Anggota::create([
            'nama' => 'Admin Perpus',
            'email' => 'admin@perpus.test',
            'password' => 'Password123!',
            'role' => 'admin',
            'no_telepon' => '081100000001',
        ]);

        $budi = Anggota::create([
            'nama' => 'Budi Santoso',
            'email' => 'budi@perpus.test',
            'password' => 'Rahasia123!',
            'role' => 'anggota',
            'no_telepon' => '081200000002',
        ]);

        $siti = Anggota::create([
            'nama' => 'Siti Rahma',
            'email' => 'siti@perpus.test',
            'password' => 'Rahasia123!',
            'role' => 'anggota',
            'no_telepon' => '081300000003',
        ]);

        $buku = [
            ['kode_buku' => 'BK-001', 'judul' => 'Keamanan Sistem Komputer', 'penulis' => 'Andi Wijaya', 'stok' => 3],
            ['kode_buku' => 'BK-002', 'judul' => 'Jaringan Komputer Dasar', 'penulis' => 'Rina Kusuma', 'stok' => 2],
            ['kode_buku' => 'BK-003', 'judul' => 'Administrasi Linux', 'penulis' => 'Dedi Pratama', 'stok' => 2],
            ['kode_buku' => 'BK-004', 'judul' => 'Pemrograman Web Modern', 'penulis' => 'Lestari Putri', 'stok' => 4],
            ['kode_buku' => 'BK-005', 'judul' => 'Basis Data Relasional', 'penulis' => 'Hendra Gunawan', 'stok' => 1],
        ];

        foreach ($buku as $data) {
            Buku::create($data);
        }

        Peminjaman::create([
            'anggota_id' => $budi->id,
            'buku_id' => 1,
            'tanggal_pinjam' => now()->subDays(7)->toDateString(),
            'status' => 'dipinjam',
            'catatan' => 'Belajar untuk UTS',
        ]);

        Peminjaman::create([
            'anggota_id' => $siti->id,
            'buku_id' => 2,
            'tanggal_pinjam' => now()->subDays(3)->toDateString(),
            'status' => 'dipinjam',
            'catatan' => 'Referensi tugas jaringan',
        ]);
    }
}
