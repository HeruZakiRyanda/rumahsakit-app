<?php

use App\Http\Controllers\AntreanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Dokter\ResepController;
use App\Http\Controllers\Farmasi\AntreanObatController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\Petugas\PendaftaranVerifikasiController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('layouts.header');
});

Route::get('/rumahsakit', [StaffController::class, 'index'])->name('rumahsakit.index');

Route::get('/pendaftaran', [PendaftaranController::class, 'create'])
    ->name('pendaftaran.create');
Route::get('/antrian-saya/{statusToken}', [PendaftaranController::class, 'status'])
    ->where('statusToken', '[A-Za-z0-9]{64}')
    ->name('pendaftaran.status');
Route::post('/pendaftaran', [PendaftaranController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('pendaftaran.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('petugas')
    ->name('petugas.')
    ->middleware(['auth', 'petugas'])
    ->group(function () {
        Route::get('/pendaftaran', [PendaftaranVerifikasiController::class, 'index'])
            ->name('pendaftaran.index');
        Route::post('/pendaftaran/{pendaftaran}/setujui', [PendaftaranVerifikasiController::class, 'approve'])
            ->name('pendaftaran.approve');
        Route::post('/pendaftaran/{pendaftaran}/tolak', [PendaftaranVerifikasiController::class, 'reject'])
            ->name('pendaftaran.reject');
        Route::get('/antrean', [AntreanController::class, 'index'])
            ->name('antrean.pasien');
        Route::patch('/antrean/{pendaftaran}', [AntreanController::class, 'updateStatus'])
            ->name('antrean.update-status');
    });

Route::prefix('dokter')
    ->name('dokter.')
    ->middleware(['auth', 'role:dokter'])
    ->group(function () {
        Route::get('/pemeriksaan', [ResepController::class, 'index'])
            ->name('pemeriksaan.index');
        Route::get('/pemeriksaan/{pendaftaran}/resep', [ResepController::class, 'create'])
            ->name('resep.create');
        Route::post('/pemeriksaan/{pendaftaran}/resep', [ResepController::class, 'store'])
            ->name('resep.store');
    });

Route::prefix('farmasi')
    ->name('farmasi.')
    ->middleware(['auth', 'role:farmasi'])
    ->group(function () {
        Route::get('/antrean-obat', [AntreanObatController::class, 'index'])
            ->name('antrean.index');
        Route::post('/resep/{resep}/serahkan', [AntreanObatController::class, 'dispense'])
            ->name('resep.dispense');
        Route::post('/obat', [AntreanObatController::class, 'storeMedicine'])
            ->name('obat.store');
        Route::post('/obat/{obat}/stok', [AntreanObatController::class, 'addStock'])
            ->name('obat.add-stock');
    });
