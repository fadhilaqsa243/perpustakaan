<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeminjamanScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.enable_vuln_routes' => true]);
        $this->seed();
    }

    public function test_vuln_anggota_hanya_melihat_peminjaman_sendiri(): void
    {
        $this->post('/vuln/login', [
            'email' => 'fadil@perpus.test',
            'password' => 'fadil12345678',
        ])->assertRedirect('/vuln/dashboard');

        $this->get('/vuln/peminjaman')
            ->assertOk()
            ->assertSee('Peminjaman Saya')
            ->assertSee('Keamanan Sistem Komputer')
            ->assertDontSee('Jaringan Komputer Dasar')
            ->assertDontSee('Siti Rahma');
    }

    public function test_vuln_admin_melihat_semua_peminjaman(): void
    {
        $this->post('/vuln/login', [
            'email' => 'admin@perpus.test',
            'password' => 'fadil12345678',
        ])->assertRedirect('/vuln/dashboard');

        $this->get('/vuln/peminjaman')
            ->assertOk()
            ->assertSee('Semua Peminjaman')
            ->assertSee('Keamanan Sistem Komputer')
            ->assertSee('Jaringan Komputer Dasar')
            ->assertSee('Siti Rahma');
    }

    public function test_secure_anggota_hanya_melihat_peminjaman_sendiri(): void
    {
        $this->post('/secure/login', [
            'email' => 'fadil@perpus.test',
            'password' => 'fadil12345678',
        ])->assertRedirect('/secure/dashboard');

        $this->get('/secure/peminjaman')
            ->assertOk()
            ->assertSee('Peminjaman Saya')
            ->assertSee('Keamanan Sistem Komputer')
            ->assertDontSee('Jaringan Komputer Dasar')
            ->assertDontSee('Siti Rahma');
    }
}
