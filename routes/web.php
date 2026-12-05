<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome_mode'));

// Versi rentan: hanya localhost dan hanya jika ENABLE_VULN_ROUTES=true.
Route::middleware('vuln.only')->prefix('vuln')->name('vuln.')->group(function () {
    Route::get('/login', fn () => 'Vuln login (TICKET-03)')->name('login');
    Route::get('/test', fn () => 'Vuln mode active')->name('test');
});

// Versi aman.
Route::prefix('secure')->name('secure.')->group(function () {
    Route::get('/login', fn () => 'Secure login (TICKET-04)')->name('login');
});
