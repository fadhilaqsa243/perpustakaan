<?php

namespace App\Http\Controllers\Secure;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use Illuminate\Http\Request;

class BukuController extends Controller
{
    /**
     * Aman SQL Injection: seluruh filter memakai parameter binding Eloquent.
     */
    public function index(Request $request)
    {
        $q = (string) $request->query('q', '');

        $buku = Buku::when($q !== '', function ($query, $q) {
            $query->where(function ($query) use ($q) {
                $query->where('judul', 'LIKE', '%'.$q.'%')
                    ->orWhere('penulis', 'LIKE', '%'.$q.'%');
            });
        })->orderBy('judul')->get();

        return view('secure.buku.index', ['buku' => $buku, 'q' => $q]);
    }

    public function create()
    {
        return view('secure.buku.form', ['buku' => null]);
    }

    public function store(Request $request)
    {
        Buku::create($this->validated($request));

        return redirect()->route('secure.buku.index')->with('status', 'Buku ditambahkan.');
    }

    public function edit(Buku $buku)
    {
        return view('secure.buku.form', ['buku' => $buku]);
    }

    public function update(Request $request, Buku $buku)
    {
        $buku->update($this->validated($request, $buku));

        return redirect()->route('secure.buku.index')->with('status', 'Buku diperbarui.');
    }

    public function destroy(Buku $buku)
    {
        $buku->delete();

        return redirect()->route('secure.buku.index')->with('status', 'Buku dihapus.');
    }

    private function validated(Request $request, ?Buku $buku = null): array
    {
        return $request->validate([
            'kode_buku' => 'required|string|max:30|unique:buku,kode_buku'.($buku ? ','.$buku->id : ''),
            'judul' => 'required|string|max:200',
            'penulis' => 'required|string|max:150',
            'stok' => 'required|integer|min:0',
        ]);
    }
}
