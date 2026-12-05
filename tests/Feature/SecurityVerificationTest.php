<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Peminjaman;
use App\Services\AesGcmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Bukti otomatis before vs after untuk Syarat 2, 3, 8, 9, 10 + paritas desain.
 * Jalankan: php artisan test --filter=SecurityVerificationTest
 */
class SecurityVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'SamaSekali123!';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['security.enable_vuln_routes' => true]);
    }

    private function fadil(): Anggota
    {
        return Anggota::where('email', 'fadil@perpus.test')->firstOrFail();
    }

    private function siti(): Anggota
    {
        return Anggota::where('email', 'siti@perpus.test')->firstOrFail();
    }

    private function peminjamanSiti(): Peminjaman
    {
        return Peminjaman::where('anggota_id', $this->siti()->id)->firstOrFail();
    }

    // ---------------------------------------------------------------- Syarat 2

    public function test_syarat_2_password_ter_hash_dan_salt_unik(): void
    {
        foreach (['satu@perpus.test', 'dua@perpus.test'] as $i => $email) {
            $this->post('/secure/register', [
                'nama' => 'User '.$i,
                'email' => $email,
                'no_telepon' => '08120000000'.$i,
                'password' => self::PASSWORD,
                'password_confirmation' => self::PASSWORD,
            ])->assertRedirect('/secure/login');
        }

        $a = Anggota::where('email', 'satu@perpus.test')->firstOrFail();
        $b = Anggota::where('email', 'dua@perpus.test')->firstOrFail();

        $this->assertNotSame(self::PASSWORD, $a->password);
        $this->assertNotSame($a->password, $b->password, 'Salt harus berbeda walau password sama.');
        $this->assertMatchesRegularExpression('/^\$(2y|argon2id)\$/', $a->password);
        $this->assertTrue(Hash::check(self::PASSWORD, $a->password));
        $this->assertTrue(Hash::check(self::PASSWORD, $b->password));
    }

    public function test_syarat_2_password_kurang_dari_8_karakter_ditolak(): void
    {
        $this->post('/secure/register', [
            'nama' => 'User Pendek',
            'email' => 'pendek@perpus.test',
            'no_telepon' => '081200000009',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('anggota', ['email' => 'pendek@perpus.test']);
    }

    // ---------------------------------------------------------------- Syarat 3

    public function test_syarat_3_aes_gcm_nonce_acak_dan_roundtrip(): void
    {
        $aes = app(AesGcmService::class);
        $nomor = '081234567890';

        $satu = $aes->encrypt($nomor);
        $dua = $aes->encrypt($nomor);

        $this->assertNotSame($nomor, $satu);
        $this->assertNotSame($satu, $dua, 'Nonce acak harus menghasilkan ciphertext berbeda.');
        $this->assertSame($nomor, $aes->decrypt($satu));
        $this->assertSame($nomor, $aes->decrypt($dua));
    }

    public function test_syarat_3_database_tidak_menyimpan_nomor_telepon_plaintext(): void
    {
        $raw = DB::table('anggota')->where('email', 'fadil@perpus.test')->value('no_telepon');

        $this->assertNotSame('081200000002', $raw);
        $this->assertStringNotContainsString('081200000002', $raw);
        $this->assertSame('081200000002', app(AesGcmService::class)->decrypt($raw));
    }

    // ---------------------------------------------------------------- Syarat 8

    public function test_syarat_8_sqli_membocorkan_buku_di_vuln(): void
    {
        $this->withSession(['vuln_user_id' => 2, 'vuln_user_role' => 'anggota', 'vuln_user_name' => 'Fadil'])
            ->get('/vuln/buku?q='.urlencode("' OR '1'='1"))
            ->assertOk()
            ->assertSee('BK-001')
            ->assertSee('BK-005');
    }

    public function test_syarat_8_sqli_tidak_membocorkan_buku_di_secure(): void
    {
        $this->actingAs($this->fadil())
            ->get('/secure/buku?q='.urlencode("' OR '1'='1"))
            ->assertOk()
            ->assertDontSee('BK-001')
            ->assertDontSee('BK-005');

        $this->actingAs($this->fadil())
            ->get('/secure/buku?q='.urlencode("' UNION SELECT * FROM anggota --"))
            ->assertOk()
            ->assertDontSee('admin@perpus.test');
    }

    // ---------------------------------------------------------------- Syarat 9

    public function test_syarat_9_xss_mentah_di_vuln_dan_ter_escape_di_secure(): void
    {
        $payload = "<script>alert('XSS')</script>";
        Peminjaman::where('id', 1)->update(['catatan' => $payload]);

        $this->withSession(['vuln_user_id' => 2, 'vuln_user_role' => 'anggota', 'vuln_user_name' => 'Fadil'])
            ->get('/vuln/peminjaman')
            ->assertOk()
            ->assertSee($payload, false);

        $secure = $this->actingAs(Anggota::where('email', 'admin@perpus.test')->firstOrFail())
            ->get('/secure/peminjaman');

        $secure->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee($payload, false);

        $this->assertStringContainsString(
            "script-src 'self'",
            (string) $secure->headers->get('Content-Security-Policy')
        );
    }

    // --------------------------------------------------------------- Syarat 10

    public function test_syarat_10_idor_bocor_di_vuln_dan_403_di_secure(): void
    {
        $milikSiti = $this->peminjamanSiti();

        $this->withSession(['vuln_user_id' => 2, 'vuln_user_role' => 'anggota', 'vuln_user_name' => 'Fadil'])
            ->get("/vuln/peminjaman/{$milikSiti->id}")
            ->assertOk()
            ->assertSee('Siti Rahma');

        $this->actingAs($this->fadil())
            ->get("/secure/peminjaman/{$milikSiti->id}")
            ->assertForbidden();

        $this->actingAs(Anggota::where('email', 'admin@perpus.test')->firstOrFail())
            ->get("/secure/peminjaman/{$milikSiti->id}")
            ->assertOk();
    }

    // ------------------------------------------------------------------ Paritas

    public function test_tamu_diarahkan_ke_login_secure_bukan_error_500(): void
    {
        $this->get('/secure/buku')->assertRedirect('/secure/login');
        $this->get('/secure/peminjaman')->assertRedirect('/secure/login');
    }

    public function test_paritas_desain_view_vuln_dan_secure_1_banding_1(): void
    {
        $relative = function (string $dir): array {
            $files = [];

            foreach (glob(resource_path("views/{$dir}/**/*.blade.php"), GLOB_BRACE) ?: [] as $file) {
                $path = str_replace('\\', '/', $file);
                $files[] = substr($path, strpos($path, "/views/{$dir}/") + strlen("/views/{$dir}/"));
            }

            foreach (glob(resource_path("views/{$dir}/*.blade.php")) ?: [] as $file) {
                $files[] = basename($file);
            }

            sort($files);

            return $files;
        };

        $vuln = $relative('vuln');
        $secure = $relative('secure');

        $this->assertNotEmpty($vuln);
        $this->assertSame($vuln, $secure, 'Setiap halaman /vuln wajib punya padanan 1:1 di /secure.');
    }
}
