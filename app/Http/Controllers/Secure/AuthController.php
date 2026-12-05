<?php

namespace App\Http\Controllers\Secure;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Services\AesGcmService;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('secure.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (! Auth::attempt($credentials)) {
            // Pesan generik: tidak membocorkan apakah email atau password yang salah.
            return back()->withInput($request->only('email'))->with('error', 'Email atau password salah.');
        }

        $request->session()->regenerate();

        return redirect()->route('secure.dashboard');
    }

    public function showRegister()
    {
        return view('secure.register');
    }

    public function register(Request $request, AesGcmService $aes)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:anggota,email',
            'no_telepon' => 'required|string|max:30',
            'password' => 'required|string|min:8|confirmed',
        ]);

        Anggota::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'no_telepon' => $aes->encrypt($validated['no_telepon']),
            'password' => Hash::make($validated['password']),
            'role' => 'anggota', // role tidak pernah diambil dari input form
        ]);

        return redirect()->route('secure.login')->with('status', 'Akun dibuat. Silakan masuk.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('secure.login');
    }
}
