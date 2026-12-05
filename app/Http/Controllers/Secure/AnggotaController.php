<?php

namespace App\Http\Controllers\Secure;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Services\AesGcmService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnggotaController extends Controller
{
    public function index(AesGcmService $aes)
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        return view('secure.anggota.index', [
            'anggota' => Anggota::orderBy('nama')->get(),
            'aes' => $aes,
        ]);
    }

    public function profil(AesGcmService $aes)
    {
        return view('secure.profil', [
            'anggota' => Auth::user(),
            'aes' => $aes,
        ]);
    }

    public function updateProfil(Request $request, AesGcmService $aes)
    {
        $data = $request->validate([
            'no_telepon' => 'required|string|max:30',
        ]);

        Auth::user()->update([
            'no_telepon' => $aes->encrypt($data['no_telepon']),
        ]);

        return back()->with('status', 'Nomor telepon diperbarui (terenkripsi AES-256-GCM).');
    }
}
