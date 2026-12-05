<?php

namespace App\Http\Controllers\Vuln;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BukuController extends Controller
{
    /**
     * Rentan SQL Injection (Syarat 8): parameter q digabung langsung.
     * Payload `' OR '1'='1` mengembalikan seluruh baris.
     */
    public function index(Request $request)
    {
        $q = (string) $request->query('q', '');

        if ($q === '') {
            $buku = DB::select('SELECT * FROM buku ORDER BY judul');
        } else {
            $buku = DB::select("SELECT * FROM buku WHERE judul LIKE '%".$q."%' OR penulis LIKE '%".$q."%' ORDER BY judul");
        }

        return view('vuln.buku.index', ['buku' => $buku, 'q' => $q]);
    }

    public function create()
    {
        return view('vuln.buku.form', ['buku' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode_buku' => 'required|string|max:30|unique:buku,kode_buku',
            'judul' => 'required|string|max:200',
            'penulis' => 'required|string|max:150',
            'stok' => 'required|integer|min:0',
        ]);

        Buku::create($data);

        return redirect()->route('vuln.buku.index')->with('status', 'Buku ditambahkan.');
    }

    public function edit(Buku $buku)
    {
        return view('vuln.buku.form', ['buku' => $buku]);
    }

    public function update(Request $request, Buku $buku)
    {
        $data = $request->validate([
            'kode_buku' => 'required|string|max:30|unique:buku,kode_buku,'.$buku->id,
            'judul' => 'required|string|max:200',
            'penulis' => 'required|string|max:150',
            'stok' => 'required|integer|min:0',
        ]);

        $buku->update($data);

        return redirect()->route('vuln.buku.index')->with('status', 'Buku diperbarui.');
    }

    public function destroy(Buku $buku)
    {
        $buku->delete();

        return redirect()->route('vuln.buku.index')->with('status', 'Buku dihapus.');
    }
}
