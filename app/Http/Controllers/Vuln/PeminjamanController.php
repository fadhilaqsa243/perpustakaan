<?php

namespace App\Http\Controllers\Vuln;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Peminjaman;
use Illuminate\Http\Request;

class PeminjamanController extends Controller
{
    public function index(Request $request)
    {
        $query = Peminjaman::with(['anggota', 'buku'])->orderByDesc('id');

        if (session('vuln_user_role') !== 'admin') {
            $query->where('anggota_id', session('vuln_user_id'));
        }

        return view('vuln.peminjaman.index', [
            'peminjaman' => $query->get(),
            'lihatSemua' => session('vuln_user_role') === 'admin',
        ]);
    }

    public function create()
    {
        return view('vuln.peminjaman.form', ['buku' => Buku::where('stok', '>', 0)->orderBy('judul')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'buku_id' => 'required|exists:buku,id',
            'catatan' => 'nullable|string',
        ]);

        Peminjaman::create([
            'anggota_id' => session('vuln_user_id'),
            'buku_id' => $data['buku_id'],
            'tanggal_pinjam' => now()->toDateString(),
            'status' => 'dipinjam',
            'catatan' => $data['catatan'] ?? null,
        ]);

        return redirect()->route('vuln.peminjaman.index')->with('status', 'Peminjaman dibuat.');
    }

    /**
     * Rentan IDOR (Syarat 10): tidak ada cek kepemilikan data.
     */
    public function show(string $id)
    {
        $peminjaman = Peminjaman::with(['anggota', 'buku'])->findOrFail($id);

        return view('vuln.peminjaman.show', ['peminjaman' => $peminjaman]);
    }

    public function kembalikan(Peminjaman $peminjaman)
    {
        $peminjaman->update([
            'status' => 'dikembalikan',
            'tanggal_kembali' => now()->toDateString(),
        ]);

        return back()->with('status', 'Peminjaman ditandai dikembalikan.');
    }

    public function destroy(Peminjaman $peminjaman)
    {
        $peminjaman->delete();

        return redirect()->route('vuln.peminjaman.index')->with('status', 'Peminjaman dihapus.');
    }
}
