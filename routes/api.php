<?php


use App\Http\Controllers\Api\JurnalApiController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TerimaPressDryerController;
use App\Http\Controllers\Api\AkuntansiRotaryJurnalController;
use App\Http\Controllers\Api\JurnalProduksiApiController;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/jurnal/store', [JurnalApiController::class, 'store']);
});

Route::prefix('jurnal/rotary')->group(function () {
    Route::post('/create', [AkuntansiRotaryJurnalController::class, 'create']);
    Route::get('/check/{noJurnal}', [AkuntansiRotaryJurnalController::class, 'check']);
});

Route::post('/terima-produksi-dryer', [TerimaPressDryerController::class, 'terima']);

Route::get('/barang/resolve-veneer', [\App\Http\Controllers\Api\BarangController::class, 'resolveVeneer']);
Route::get('/barang/resolve-plywood', [\App\Http\Controllers\Api\BarangController::class, 'resolvePlywood']);
Route::get('/barang/resolve-penolong', [\App\Http\Controllers\Api\BarangController::class, 'resolvePenolong']);
Route::get('/barang/resolve-kayu', [\App\Http\Controllers\Api\BarangController::class, 'resolveKayu']);

// API generik jurnal produksi dari ERP (semua jenis produksi). Auth: header X-API-KEY.
Route::post('/jurnal/produksi', [JurnalProduksiApiController::class, 'store']);

// API Penjualan dari ERP. Auth: header X-API-KEY.
Route::post('/penjualan/store', [\App\Http\Controllers\Api\PenjualanApiController::class, 'store']);

// API Customer / Pembeli dari ERP. Auth: header X-API-KEY.
Route::post('/customer/resolve-or-create', [\App\Http\Controllers\Api\CustomerApiController::class, 'resolveOrCreate']);
Route::get('/customer/list', [\App\Http\Controllers\Api\CustomerApiController::class, 'list']);

// API Supplier dari ERP. Auth: header X-API-KEY.
Route::post('/supplier/resolve-or-create', [\App\Http\Controllers\Api\SupplierApiController::class, 'resolveOrCreate']);
Route::get('/supplier/list', [\App\Http\Controllers\Api\SupplierApiController::class, 'list']);
Route::put('/supplier/{id}', [\App\Http\Controllers\Api\SupplierApiController::class, 'update']);

// API Retur Penjualan dari ERP. Auth: header X-API-KEY.
Route::post('/retur-penjualan/store', [\App\Http\Controllers\Api\ReturnPenjualanApiController::class, 'store']);
