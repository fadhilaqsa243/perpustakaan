<?php

namespace App\Http\Controllers\Vuln;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('vuln.login');
    }

    /**
     * Rentan SQL Injection (Syarat 8): input digabung langsung ke query.
     * Payload `' OR '1'='1` pada email akan membypass autentikasi.
     */
    public function login(Request $request)
    {
        $sql = "SELECT * FROM anggota WHERE email = '".$request->email."' AND password = '".$request->password."'";
        $user = DB::select($sql)[0] ?? null;

        // Fallback login normal (password seeder di-hash).
        if (! $user) {
            $candidate = Anggota::where('email', $request->email)->first();
            if ($candidate && Hash::check((string) $request->password, $candidate->password)) {
                $user = $candidate;
            }
        }

        if (! $user) {
            return back()->withInput()->with('error', 'Email atau password salah.');
        }

        // Rentan session fixation: tidak ada session()->regenerate().
        $request->session()->put('vuln_user_id', $user->id);
        $request->session()->put('vuln_user_role', $user->role);
        $request->session()->put('vuln_user_name', $user->nama);

        return redirect()->route('vuln.peminjaman.index');
    }

    public function showRegister()
    {
        return view('vuln.register');
    }

    /**
     * Rentan Syarat 2: password disimpan plaintext (tanpa hash & salt).
     */
    public function register(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:anggota,email',
            'no_telepon' => 'required|string|max:30',
            'password' => 'required|string|min:8|confirmed',
        ]);

        DB::insert(
            "INSERT INTO anggota (nama, email, password, role, no_telepon, created_at, updated_at) VALUES (?, ?, ?, 'anggota', ?, datetime('now'), datetime('now'))",
            [$request->nama, $request->email, $request->password, $request->no_telepon]
        );

        return redirect()->route('vuln.login')->with('status', 'Akun dibuat. Silakan masuk.');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['vuln_user_id', 'vuln_user_role', 'vuln_user_name']);

        return redirect()->route('vuln.login');
    }
}
