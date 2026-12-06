<?php

use App\Http\Controllers\Secure\AnggotaController as SecureAnggotaController;
use App\Http\Controllers\Secure\AuthController as SecureAuthController;
use App\Http\Controllers\Secure\BukuController as SecureBukuController;
use App\Http\Controllers\Secure\PeminjamanController as SecurePeminjamanController;
use App\Http\Controllers\Vuln\AnggotaController;
use App\Http\Controllers\Vuln\AuthController;
use App\Http\Controllers\Vuln\BukuController;
use App\Http\Controllers\Vuln\PeminjamanController;
use App\Models\Buku;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // Di server/VM, mode vulnerable dimatikan: langsung arahkan ke aplikasi aman.
    return config('security.enable_vuln_routes')
        ? view('welcome_mode')
        : redirect()->route('secure.login');
});

// Versi rentan: hanya localhost dan hanya jika ENABLE_VULN_ROUTES=true.
Route::middleware('vuln.only')->prefix('vuln')->name('vuln.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.store');
    Route::get('test', fn () => 'Vuln mode active')->name('test');

    Route::middleware('vuln.session')->group(function () {
        Route::get('dashboard', function () {
            $buku = Buku::withCount('peminjaman')->orderBy('id')->get();

            return view('vuln.dashboard', ['buku' => $buku, 'terpilih' => $buku->get(2), 'prefix' => 'vuln']);
        })->name('dashboard');
        Route::get('profil', [AnggotaController::class, 'profil'])->name('profil');
        Route::patch('profil', [AnggotaController::class, 'updateProfil'])->name('profil.update');
        Route::get('anggota', [AnggotaController::class, 'index'])->name('anggota.index');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('buku', [BukuController::class, 'index'])->name('buku.index');
        Route::get('buku/create', [BukuController::class, 'create'])->name('buku.create');
        Route::post('buku', [BukuController::class, 'store'])->name('buku.store');
        Route::get('buku/{buku}/edit', [BukuController::class, 'edit'])->name('buku.edit');
        Route::put('buku/{buku}', [BukuController::class, 'update'])->name('buku.update');
        Route::delete('buku/{buku}', [BukuController::class, 'destroy'])->name('buku.destroy');

        Route::get('peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
        Route::get('peminjaman/create', [PeminjamanController::class, 'create'])->name('peminjaman.create');
        Route::post('peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');
        Route::get('peminjaman/{peminjaman}', [PeminjamanController::class, 'show'])->name('peminjaman.show');
        Route::patch('peminjaman/{peminjaman}/kembalikan', [PeminjamanController::class, 'kembalikan'])->name('peminjaman.kembalikan');
        Route::delete('peminjaman/{peminjaman}', [PeminjamanController::class, 'destroy'])->name('peminjaman.destroy');
    });
});

// Versi aman.
Route::middleware('secure.headers')->prefix('secure')->name('secure.')->group(function () {
    Route::get('login', [SecureAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [SecureAuthController::class, 'login'])->name('login.attempt');
    Route::get('register', [SecureAuthController::class, 'showRegister'])->name('register');
    Route::post('register', [SecureAuthController::class, 'register'])->name('register.store');

    Route::middleware('auth')->group(function () {
        Route::get('dashboard', function () {
            $buku = Buku::withCount('peminjaman')->orderBy('id')->get();

            return view('secure.dashboard', ['buku' => $buku, 'terpilih' => $buku->get(2), 'prefix' => 'secure']);
        })->name('dashboard');
        Route::get('profil', [SecureAnggotaController::class, 'profil'])->name('profil');
        Route::patch('profil', [SecureAnggotaController::class, 'updateProfil'])->name('profil.update');
        Route::get('anggota', [SecureAnggotaController::class, 'index'])->name('anggota.index');
        Route::post('logout', [SecureAuthController::class, 'logout'])->name('logout');

        Route::get('buku', [SecureBukuController::class, 'index'])->name('buku.index');

        Route::middleware('admin')->group(function () {
            Route::get('buku/create', [SecureBukuController::class, 'create'])->name('buku.create');
            Route::post('buku', [SecureBukuController::class, 'store'])->name('buku.store');
            Route::get('buku/{buku}/edit', [SecureBukuController::class, 'edit'])->name('buku.edit');
            Route::put('buku/{buku}', [SecureBukuController::class, 'update'])->name('buku.update');
            Route::delete('buku/{buku}', [SecureBukuController::class, 'destroy'])->name('buku.destroy');
        });

        Route::get('peminjaman', [SecurePeminjamanController::class, 'index'])->name('peminjaman.index');
        Route::get('peminjaman/create', [SecurePeminjamanController::class, 'create'])->name('peminjaman.create');
        Route::post('peminjaman', [SecurePeminjamanController::class, 'store'])->name('peminjaman.store');
        Route::get('peminjaman/{peminjaman}', [SecurePeminjamanController::class, 'show'])->name('peminjaman.show');

        Route::middleware('admin')->group(function () {
            Route::patch('peminjaman/{peminjaman}/kembalikan', [SecurePeminjamanController::class, 'kembalikan'])->name('peminjaman.kembalikan');
            Route::delete('peminjaman/{peminjaman}', [SecurePeminjamanController::class, 'destroy'])->name('peminjaman.destroy');
        });
    });
});