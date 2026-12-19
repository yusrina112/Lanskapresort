<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\AdminOnly;
use Illuminate\Support\Facades\Route;

// ---------- Publik ----------
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/unit/{villa:slug}', [SiteController::class, 'unit'])->name('unit');
Route::get('/api/siteplan', [SiteController::class, 'map'])->name('api.map');
Route::post('/midtrans/notify', [SiteController::class, 'notify'])->name('midtrans.notify'); // kecualikan dari CSRF (lihat README)

// ---------- Login Google (customer & admin) ----------
Route::get('/masuk', fn () => redirect()->route('google.redirect'))->name('login');
Route::get('/auth/google', [AuthController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/callback', [AuthController::class, 'callback']);
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/pesanan', [SiteController::class, 'mine'])->name('bookings.mine');
    Route::post('/unit/{villa}/pesan', [SiteController::class, 'book'])->name('booking.store');
    Route::get('/pesanan/{booking:code}', [SiteController::class, 'booking'])->name('booking.show');
    Route::post('/pesanan/{booking:code}/bayar/{installment}', [SiteController::class, 'pay'])->name('booking.pay');
});

// ---------- Simpan Posisi Siteplan (AdminOnly) ----------
Route::post('/api/map/positions', [AdminController::class, 'unitPositions'])
    ->middleware(['auth', AdminOnly::class])
    ->name('api.map.positions');

// ---------- Admin (hanya ADMIN_EMAIL) ----------
Route::prefix('admin')->name('admin.')->middleware(AdminOnly::class)->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('unit', [AdminController::class, 'units'])->name('units');
    Route::delete('siteplan', [AdminController::class, 'siteplanDestroy'])->name('siteplan.destroy');
    Route::delete('/unit/{villa}', [AdminController::class, 'unitDestroy'])->name('unit.destroy');
    Route::post('unit', [AdminController::class, 'unitStore'])->name('unit.store');
    Route::post('unit/import', [AdminController::class, 'unitImport'])->name('unit.import');
    Route::put('unit/{villa}', [AdminController::class, 'unitUpdate'])->name('unit.update');
    Route::post('siteplan', [AdminController::class, 'siteplanSave'])->name('siteplan.save');

   Route::get('tipe', [AdminController::class, 'types'])->name('types');
Route::post('tipe', [AdminController::class, 'typeStore'])->name('type.store');
Route::put('tipe/{type}', [AdminController::class, 'typeUpdate'])->name('type.update');
Route::delete('tipe/{type}', [AdminController::class, 'typeDestroy'])->name('type.destroy');

    Route::get('transaksi', [AdminController::class, 'bookings'])->name('bookings');
    Route::get('transaksi/{booking}', [AdminController::class, 'booking'])->name('booking');
    Route::post('transaksi/{booking}/batal', [AdminController::class, 'cancel'])->name('booking.cancel');
    Route::post('transaksi/{booking}/ppjb', [AdminController::class, 'ppjb'])->name('booking.ppjb');
    Route::post('tagihan/{installment}/bayar', [AdminController::class, 'pay'])->name('installment.pay');

    Route::get('laporan', [AdminController::class, 'report'])->name('report');
    Route::post('pengeluaran', [AdminController::class, 'expenseStore'])->name('expense.store');
    Route::delete('pengeluaran/{expense}', [AdminController::class, 'expenseDelete'])->name('expense.delete');

    Route::get('pengaturan', [AdminController::class, 'settings'])->name('settings');
    Route::post('pengaturan', [AdminController::class, 'settingsSave'])->name('settings.save');
});