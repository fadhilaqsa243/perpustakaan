<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Services\AesGcmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AesGcmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_enkripsi_dekripsi_roundtrip(): void
    {
        $aes = app(AesGcmService::class);

        $encrypted = $aes->encrypt('081234567890');

        $this->assertNotSame('081234567890', $encrypted);
        $this->assertSame('081234567890', $aes->decrypt($encrypted));
    }

    public function test_nonce_acak_membuat_ciphertext_berbeda(): void
    {
        $aes = app(AesGcmService::class);

        $a = $aes->encrypt('081234567890');
        $b = $aes->encrypt('081234567890');

        $this->assertNotSame($a, $b);
        $this->assertSame($aes->decrypt($a), $aes->decrypt($b));
    }

    public function test_ciphertext_dimodifikasi_gagal_didekripsi(): void
    {
        $aes = app(AesGcmService::class);
        $raw = base64_decode($aes->encrypt('081234567890'), true);
        $raw[strlen($raw) - 1] = chr(ord($raw[strlen($raw) - 1]) ^ 0xFF);

        $this->expectException(RuntimeException::class);

        $aes->decrypt(base64_encode($raw));
    }

    public function test_kunci_tidak_valid_ditolak(): void
    {
        config(['security.data_encryption_key' => 'bukan-hex']);

        $this->expectException(RuntimeException::class);

        app(AesGcmService::class)->encrypt('081234567890');
    }

    public function test_seeder_menyimpan_no_telepon_terenkripsi(): void
    {
        $fadil = Anggota::where('email', 'fadil@perpus.test')->firstOrFail();

        $this->assertNotSame('081200000002', $fadil->no_telepon);
        $this->assertSame('081200000002', app(AesGcmService::class)->decrypt($fadil->no_telepon));
    }

    public function test_profil_dan_halaman_admin_menampilkan_nomor_terdekripsi(): void
    {
        $fadil = Anggota::where('email', 'fadil@perpus.test')->firstOrFail();
        $admin = Anggota::where('email', 'admin@perpus.test')->firstOrFail();

        $this->actingAs($fadil)->get('/secure/profil')->assertOk()->assertSee('081200000002');

        $this->actingAs($admin)->get('/secure/anggota')->assertOk()->assertSee('081300000003');

        $this->actingAs($fadil)->get('/secure/anggota')->assertForbidden();
    }
}
