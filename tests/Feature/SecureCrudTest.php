<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Peminjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecureCrudTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $admin;

    private Anggota $fadil;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['security.enable_vuln_routes' => true]);

        $this->admin = Anggota::where('email', 'admin@perpus.test')->firstOrFail();
        $this->fadil = Anggota::where('email', 'fadil@perpus.test')->firstOrFail();
    }

    public function test_admin_dapat_crud_buku(): void
    {
        $this->actingAs($this->admin)->post('/secure/buku', [
            'kode_buku' => 'BK-100',
            'judul' => 'Buku Uji',
            'penulis' => 'Penulis Uji',
            'stok' => 2,
        ])->assertRedirect('/secure/buku');

        $buku = Buku::where('kode_buku', 'BK-100')->firstOrFail();

        $this->actingAs($this->admin)->put("/secure/buku/{$buku->id}", [
            'kode_buku' => 'BK-100',
            'judul' => 'Buku Uji Revisi',
            'penulis' => 'Penulis Uji',
            'stok' => 5,
        ])->assertRedirect('/secure/buku');

        $this->assertSame('Buku Uji Revisi', $buku->fresh()->judul);

        $this->actingAs($this->admin)->delete("/secure/buku/{$buku->id}")->assertRedirect('/secure/buku');
        $this->assertDatabaseMissing('buku', ['id' => $buku->id]);
    }

    public function test_anggota_biasa_tidak_boleh_menulis_buku(): void
    {
        $buku = Buku::firstOrFail();

        $this->actingAs($this->fadil)->get('/secure/buku/create')->assertForbidden();
        $this->actingAs($this->fadil)->post('/secure/buku', [])->assertForbidden();
        $this->actingAs($this->fadil)->get("/secure/buku/{$buku->id}/edit")->assertForbidden();
        $this->actingAs($this->fadil)->put("/secure/buku/{$buku->id}", [])->assertForbidden();
        $this->actingAs($this->fadil)->delete("/secure/buku/{$buku->id}")->assertForbidden();
    }

    public function test_pencarian_aman_kebal_sqli(): void
    {
        $payload = urlencode("' OR '1'='1");

        $secure = $this->actingAs($this->admin)->get('/secure/buku?q='.$payload);
        $secure->assertOk()->assertDontSee('BK-001')->assertDontSee('BK-005');

        $vuln = $this->withSession(['vuln_user_id' => 2, 'vuln_user_role' => 'anggota', 'vuln_user_name' => 'Fadil'])
            ->get('/vuln/buku?q='.$payload);
        $vuln->assertOk()->assertSee('BK-001');
    }

    public function test_anggota_id_peminjaman_diambil_dari_sesi_bukan_form(): void
    {
        $buku = Buku::firstOrFail();

        $this->actingAs($this->fadil)->post('/secure/peminjaman', [
            'buku_id' => $buku->id,
            'catatan' => 'Pinjam aman',
            'anggota_id' => 3, // percobaan memalsukan kepemilikan
        ])->assertRedirect('/secure/peminjaman');

        $this->assertDatabaseHas('peminjaman', [
            'anggota_id' => 2,
            'buku_id' => $buku->id,
            'catatan' => 'Pinjam aman',
        ]);
    }

    public function test_anggota_hanya_melihat_peminjaman_miliknya(): void
    {
        $response = $this->actingAs($this->fadil)->get('/secure/peminjaman');

        $response->assertOk()
            ->assertSee('Belajar untuk UTS')
            ->assertDontSee('Referensi tugas jaringan');
    }

    public function test_admin_melihat_semua_dan_dapat_kembalikan_serta_hapus(): void
    {
        $peminjaman = Peminjaman::orderBy('id')->firstOrFail();

        $this->actingAs($this->admin)->get('/secure/peminjaman')
            ->assertOk()
            ->assertSee('Belajar untuk UTS')
            ->assertSee('Referensi tugas jaringan');

        $this->actingAs($this->admin)->patch("/secure/peminjaman/{$peminjaman->id}/kembalikan")
            ->assertRedirect();
        $this->assertSame('dikembalikan', $peminjaman->fresh()->status);

        $this->actingAs($this->admin)->delete("/secure/peminjaman/{$peminjaman->id}")
            ->assertRedirect('/secure/peminjaman');
        $this->assertDatabaseMissing('peminjaman', ['id' => $peminjaman->id]);
    }
}
