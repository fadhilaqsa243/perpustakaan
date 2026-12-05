<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Peminjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecureIdorTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;

    private Anggota $fadil;

    private Peminjaman $milikFadil;

    private Peminjaman $milikSiti;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['security.enable_vuln_routes' => true]);

        $this->admin = Anggota::where('email', 'admin@perpus.test')->firstOrFail();
        $this->fadil = Anggota::where('email', 'fadil@perpus.test')->firstOrFail();
        $this->milikFadil = Peminjaman::where('anggota_id', $this->fadil->id)->firstOrFail();
        $this->milikSiti = Peminjaman::where('anggota_id', Anggota::where('email', 'siti@perpus.test')->firstOrFail()->id)->firstOrFail();
    }

    public function test_fadil_ditolak_403_saat_membuka_peminjaman_siti(): void
    {
        $this->actingAs($this->fadil)
            ->get("/secure/peminjaman/{$this->milikSiti->id}")
            ->assertForbidden();
    }

    public function test_fadil_boleh_membuka_peminjaman_miliknya(): void
    {
        $this->actingAs($this->fadil)
            ->get("/secure/peminjaman/{$this->milikFadil->id}")
            ->assertOk()
            ->assertSee($this->milikFadil->buku->judul);
    }

    public function test_admin_boleh_membuka_semua_peminjaman(): void
    {
        $this->actingAs($this->admin)->get("/secure/peminjaman/{$this->milikFadil->id}")->assertOk();
        $this->actingAs($this->admin)->get("/secure/peminjaman/{$this->milikSiti->id}")->assertOk();
    }

    public function test_vuln_masih_membocorkan_peminjaman_siti(): void
    {
        $this->withSession(['vuln_user_id' => 2, 'vuln_user_role' => 'anggota', 'vuln_user_name' => 'Fadil'])
            ->get("/vuln/peminjaman/{$this->milikSiti->id}")
            ->assertOk()
            ->assertSee('Siti Rahma');
    }

    public function test_cookie_sesi_http_only_dan_same_site_lax(): void
    {
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));

        // Driver array (setelan phpunit) tidak pernah mengirim cookie, jadi pakai file untuk membuktikan flag.
        $dir = storage_path('framework/testing/sessions');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        config(['session.driver' => 'file', 'session.files' => $dir]);

        $cookies = $this->get('/secure/login')->headers->getCookies();

        $session = collect($cookies)->first(fn ($c) => $c->getName() === config('session.cookie'));

        $this->assertNotNull($session, 'Cookie sesi tidak ditemukan.');
        $this->assertTrue($session->isHttpOnly(), 'Cookie sesi wajib HttpOnly.');
        $this->assertSame('lax', strtolower((string) $session->getSameSite()), 'Cookie sesi wajib SameSite=Lax.');
    }

    public function test_env_example_mewajibkan_cookie_sesi_aman(): void
    {
        $env = file_get_contents(base_path('.env.example'));

        $this->assertMatchesRegularExpression('/^SESSION_HTTP_ONLY=true$/m', $env);
        $this->assertMatchesRegularExpression('/^SESSION_SECURE_COOKIE=true$/m', $env);
        $this->assertMatchesRegularExpression('/^SESSION_SAME_SITE=lax$/m', $env);
    }
}
