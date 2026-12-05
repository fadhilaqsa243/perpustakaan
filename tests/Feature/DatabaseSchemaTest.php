<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Peminjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_data_uji_sesuai_spesifikasi(): void
    {
        $this->seed();

        $this->assertSame(3, Anggota::count());
        $this->assertSame(5, Buku::count());
        $this->assertSame(2, Peminjaman::count());

        $budi = Anggota::where('email', 'budi@perpus.test')->firstOrFail();
        $siti = Anggota::where('email', 'siti@perpus.test')->firstOrFail();

        $this->assertSame(2, $budi->id);
        $this->assertSame(3, $siti->id);
        $this->assertTrue($budi->isAdmin() === false);
        $this->assertTrue(Anggota::where('email', 'admin@perpus.test')->firstOrFail()->isAdmin());

        $this->assertTrue(Hash::check('Rahasia123!', $budi->password));
        $this->assertTrue(Hash::check('Rahasia123!', $siti->password));
        $this->assertNotSame($budi->password, $siti->password);
    }
}
