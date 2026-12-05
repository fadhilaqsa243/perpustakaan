<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Peminjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['security.enable_vuln_routes' => true]);
    }

    public function test_header_keamanan_dipasang_pada_route_secure(): void
    {
        $response = $this->get('/secure/login');

        $response->assertOk();
        $this->assertStringContainsString("default-src 'self'", $response->headers->get('Content-Security-Policy'));
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_xss_catatan_ter_escape_di_secure_dan_mentah_di_vuln(): void
    {
        $payload = "<script>alert('XSS')</script>";
        Peminjaman::where('id', 1)->update(['catatan' => $payload]);

        $admin = Anggota::where('email', 'admin@perpus.test')->firstOrFail();

        $secure = $this->actingAs($admin)->get('/secure/peminjaman');
        $secure->assertOk()->assertSee($payload)->assertDontSee($payload, false);

        $vuln = $this->withSession(['vuln_user_id' => 2, 'vuln_user_role' => 'anggota', 'vuln_user_name' => 'Fadil'])
            ->get('/vuln/peminjaman');
        $vuln->assertOk()->assertSee($payload, false);
    }

    public function test_tidak_ada_raw_output_di_views_secure(): void
    {
        $files = glob(resource_path('views/secure/**/*.blade.php'), GLOB_BRACE) ?: [];
        $files = array_merge($files, glob(resource_path('views/secure/*.blade.php')) ?: []);

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $this->assertStringNotContainsString('{!!', file_get_contents($file), "Raw output ditemukan di {$file}");
        }
    }
}
