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

        $fadil = Anggota::where('email', 'fadil@perpus.test')->firstOrFail();
        $siti = Anggota::where('email', 'siti@perpus.test')->firstOrFail();

        $this->assertSame(2, $fadil->id);
        $this->assertSame(3, $siti->id);
        $this->assertTrue($fadil->isAdmin() === false);
        $this->assertTrue(Anggota::where('email', 'admin@perpus.test')->firstOrFail()->isAdmin());

        $this->assertTrue(Hash::check('fadil12345678', $fadil->password));
        $this->assertTrue(Hash::check('fadil12345678', $siti->password));
        $this->assertNotSame($fadil->password, $siti->password);
    }
}
