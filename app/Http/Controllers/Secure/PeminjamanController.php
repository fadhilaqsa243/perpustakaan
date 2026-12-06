<?php

namespace App\Http\Controllers\Secure;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Services\AesGcmService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PeminjamanController extends Controller
{
    public function index()
    {
        $query = Peminjaman::with(['anggota', 'buku'])->orderByDesc('id');

        if (! Auth::user()->isAdmin()) {
            $query->where('anggota_id', Auth::id());
        }

        return view('secure.peminjaman.index', [
            'peminjaman' => $query->get(),
            'lihatSemua' => Auth::user()->isAdmin(),
        ]);
    }

    public function create()
    {
        return view('secure.peminjaman.form', ['buku' => Buku::where('stok', '>', 0)->orderBy('judul')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'buku_id' => 'required|exists:buku,id',
            'catatan' => 'nullable|string',
        ]);

        // anggota_id selalu dari sesi terautentikasi, bukan input form.
        Peminjaman::create([
            'anggota_id' => Auth::id(),
            'buku_id' => $data['buku_id'],
            'tanggal_pinjam' => now()->toDateString(),
            'status' => 'dipinjam',
            'catatan' => $data['catatan'] ?? null,
        ]);

        return redirect()->route('secure.peminjaman.index')->with('status', 'Peminjaman dibuat.');
    }

    public function show(Peminjaman $peminjaman, AesGcmService $aes)
    {
        Gate::authorize('view', $peminjaman);

        $peminjaman->load(['anggota', 'buku']);

        return view('secure.peminjaman.show', ['peminjaman' => $peminjaman, 'aes' => $aes]);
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
        Gate::authorize('delete', $peminjaman);

        $peminjaman->delete();

        return redirect()->route('secure.peminjaman.index')->with('status', 'Peminjaman dihapus.');
    }
}
