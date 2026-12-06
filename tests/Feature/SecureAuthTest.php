<?php

namespace Tests\Feature;

use App\Models\Anggota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecureAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_registrasi_menolak_password_kurang_dari_8_karakter(): void
    {
        $this->post('/secure/register', [
            'nama' => 'User Baru',
            'email' => 'baru@perpus.test',
            'no_telepon' => '081234567890',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('anggota', ['email' => 'baru@perpus.test']);
    }

    public function test_registrasi_menyimpan_password_ter_hash_dan_role_anggota(): void
    {
        $this->post('/secure/register', [
            'nama' => 'User Baru',
            'email' => 'baru@perpus.test',
            'no_telepon' => '081234567890',
            'password' => 'Rahasia456!',
            'password_confirmation' => 'Rahasia456!',
            'role' => 'admin', // percobaan mass-assignment harus diabaikan
        ])->assertRedirect('/secure/login');

        $baru = Anggota::where('email', 'baru@perpus.test')->firstOrFail();

        $this->assertSame('anggota', $baru->role);
        $this->assertNotSame('Rahasia456!', $baru->password);
        $this->assertMatchesRegularExpression('/^\$(2y|argon2id)\$/', $baru->password);
        $this->assertTrue(Hash::check('Rahasia456!', $baru->password));
    }

    public function test_hash_dua_akun_dengan_password_sama_tetap_berbeda(): void
    {
        // Syarat 2: password identik tetap menghasilkan hash berbeda (salt unik).
        foreach (['satu@perpus.test', 'dua@perpus.test'] as $email) {
            $this->post('/secure/register', [
                'nama' => 'Uji Salt',
                'email' => $email,
                'no_telepon' => '081234567890',
                'password' => 'SamaSekali123!',
                'password_confirmation' => 'SamaSekali123!',
            ])->assertRedirect('/secure/login');
        }

        $satu = Anggota::where('email', 'satu@perpus.test')->firstOrFail();
        $dua = Anggota::where('email', 'dua@perpus.test')->firstOrFail();

        $this->assertTrue(Hash::check('SamaSekali123!', $satu->password));
        $this->assertTrue(Hash::check('SamaSekali123!', $dua->password));
        $this->assertNotSame($satu->password, $dua->password);
    }

    public function test_login_aman_berhasil_dan_logout_menghapus_sesi(): void
    {
        $this->post('/secure/login', [
            'email' => 'fadil@perpus.test',
            'password' => 'fadil12345678',
        ])->assertRedirect('/secure/dashboard');

        $this->assertAuthenticatedAs(Anggota::where('email', 'fadil@perpus.test')->first());

        $this->post('/secure/logout')->assertRedirect('/secure/login');
        $this->assertGuest();
    }

    public function test_login_menolak_payload_sqli(): void
    {
        $this->from('/secure/login')->post('/secure/login', [
            'email' => "' OR '1'='1' --",
            'password' => 'apa-saja',
        ])->assertRedirect('/secure/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
