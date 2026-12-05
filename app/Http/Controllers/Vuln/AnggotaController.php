<?php

namespace App\Http\Controllers\Vuln;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use Illuminate\Http\Request;

class AnggotaController extends Controller
{
    public function index()
    {
        // Rentan: tidak ada cek role admin, seluruh nomor telepon tampil plaintext.
        return view('vuln.anggota.index', ['anggota' => Anggota::orderBy('nama')->get()]);
    }

    public function profil()
    {
        return view('vuln.profil', ['anggota' => Anggota::findOrFail(session('vuln_user_id'))]);
    }

    public function updateProfil(Request $request)
    {
        $data = $request->validate([
            'no_telepon' => 'required|string|max:30',
        ]);

        Anggota::findOrFail(session('vuln_user_id'))->update(['no_telepon' => $data['no_telepon']]);

        return back()->with('status', 'Nomor telepon diperbarui (plaintext).');
    }
}
