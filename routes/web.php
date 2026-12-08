<?php

use App\Http\Controllers\Api\BookkeepingAuthController;
use App\Http\Controllers\BookkeepingSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PemilikAccountController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureBookkeepingRole;
use Illuminate\Support\Facades\Route;

// Session login legacy (dipertahankan untuk kompatibilitas halaman web)
Route::get('/login', [BookkeepingSessionController::class, 'create'])->name('pembukuan.login');
Route::post('/login', [BookkeepingSessionController::class, 'store'])->middleware('throttle:5,1')->name('pembukuan.login.store');
Route::post('/logout', [BookkeepingSessionController::class, 'destroy'])->middleware('auth')->name('pembukuan.logout');

// API Bearer Token auth (untuk akses API terlindungi)
Route::post('/api/auth/login', [BookkeepingAuthController::class, 'login'])->middleware('throttle:5,1')->name('pembukuan.api.login');
Route::post('/api/auth/logout', [BookkeepingAuthController::class, 'logout'])->middleware('auth:sanctum')->name('pembukuan.api.logout');

// Dashboard shell requires an active bookkeeping session; API data remains Bearer-token protected.
Route::get('/', [DashboardController::class, 'index'])
    ->middleware(['auth', EnsureActiveUser::class, EnsureBookkeepingRole::class])
    ->name('pembukuan.dashboard');

// Protected API routes — memerlukan Bearer Token, role pembukuan/pemilik, dan akun aktif
Route::middleware(['auth:sanctum', EnsureActiveUser::class, EnsureBookkeepingRole::class])->group(function (): void {
    Route::get('/dashboard/jurnal', [DashboardController::class, 'jurnal'])->name('pembukuan.jurnal');
    Route::get('/dashboard/keuangan', [DashboardController::class, 'keuangan'])->name('pembukuan.keuangan');
    Route::get('/dashboard/laporan.csv', [DashboardController::class, 'export'])->name('pembukuan.export');
    Route::get('/dashboard/pengeluaran.csv', [DashboardController::class, 'exportExpenses'])->name('pembukuan.export-expenses');
    Route::get('/dashboard/pengeluaran', [PengeluaranController::class, 'index'])->name('pengeluaran.index');
    Route::post('/dashboard/pengeluaran', [PengeluaranController::class, 'store'])->name('pengeluaran.store');
    Route::put('/dashboard/pengeluaran/{pengeluaran}', [PengeluaranController::class, 'update'])->name('pengeluaran.update');
    Route::delete('/dashboard/pengeluaran/{pengeluaran}', [PengeluaranController::class, 'destroy'])->name('pengeluaran.destroy');
    Route::get('/dashboard/akun', [PemilikAccountController::class, 'index'])->name('pembukuan.akun.index');
    Route::put('/dashboard/akun/{accountId}', [PemilikAccountController::class, 'update'])
        ->whereNumber('accountId')
        ->name('pembukuan.akun.update');
});
