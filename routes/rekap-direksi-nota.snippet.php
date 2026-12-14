// === TAMBAHKAN di routes/web.php (di bawah baris "use" yang lain di atas) ===
// use App\Http\Controllers\RekapDireksiNotaController;
//
// === lalu tambahkan route ini di bagian bawah web.php ===
Route::get('/admin/rekap-direksi/nota/{jurnal}', [\App\Http\Controllers\RekapDireksiNotaController::class, 'show'])
    ->whereNumber('jurnal')
    ->middleware(['web', 'auth'])
    ->name('rekap-direksi.nota');
