<?php

use App\Http\Controllers\BarangController;
use App\Http\Controllers\HargaBarangController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\KonversiSatuanController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ProdusenController;
use App\Http\Controllers\SatuanController;
use App\Http\Controllers\StokAwalController;
use App\Http\Controllers\StokBarangController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('login');
})->name('home');



Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth', 'verified')->group(function(){
    Route::resource('barang', BarangController::class);
    Route::resource('kategori', KategoriController::class);
    Route::resource('satuan', SatuanController::class);
    Route::resource('produsen', ProdusenController::class);
    Route::resource('supplier', SupplierController::class);
    Route::resource('konversi', KonversiSatuanController::class);
    Route::resource('stokbarang', StokBarangController::class);
    Route::resource('stokawal', StokAwalController::class);
    Route::resource('pembelian', PembelianController::class);
    Route::resource('harga', HargaBarangController::class);
    Route::resource('penjualan', PenjualanController::class);
    //Stok Awal Season
    Route::post('/stokawal/draft', [StokAwalController::class, 'storeToSession'])->name('stokawal.draft');
    Route::post('/stokawal/commit', [StokAwalController::class, 'storeFinal'])->name('stokawal.commit');
    Route::post('/stokawal/draft/reset', [StokAwalController::class, 'resetDraft'])->name('stokawal.draft.reset');
    //Api Untuk satuan di form pembelian
    Route::get('/barang-dengan-konversi', [BarangController::class, 'barangDenganKonversi']);
    Route::get('/barang/{id}/konversi', [BarangController::class, 'konversiBarang']);
    //Pembelian
    Route::post('/faktur', [PembelianController::class, 'storeFaktur'])->name('faktur.draft');
    Route::post('/detail', [PembelianController::class, 'storeDetail'])->name('detail_barang.draft');
    Route::delete('/detail/{index}', [PembelianController::class, 'deleteDetail'])->name('detail.hapus');
    Route::post('/final', [PembelianController::class, 'finalSimpan'])->name('pembelian.final');
    Route::post('/reset', [PembelianController::class, 'reset'])->name('reset_pembelian.draft');

});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
