<?php

use App\Http\Controllers\Vuln\AuthController;
use App\Http\Controllers\Vuln\BukuController;
use App\Http\Controllers\Vuln\PeminjamanController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome_mode'));

// Versi rentan: hanya localhost dan hanya jika ENABLE_VULN_ROUTES=true.
Route::middleware('vuln.only')->prefix('vuln')->name('vuln.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.store');
    Route::get('test', fn () => 'Vuln mode active')->name('test');

    Route::middleware('vuln.session')->group(function () {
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
Route::prefix('secure')->name('secure.')->group(function () {
    Route::get('login', fn () => 'Secure login (TICKET-04)')->name('login');
});
