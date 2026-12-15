<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CatatMaintenanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KomputerController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\PrinterController;
use App\Http\Middleware\PastikanAdminAktif;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/komputer', KomputerController::class)->middleware(PastikanAdminAktif::class.':opsional')->name('komputer');
Route::get('/printer', PrinterController::class)->middleware(PastikanAdminAktif::class.':opsional')->name('printer');
Route::get('/maintenance', MaintenanceController::class)->middleware(PastikanAdminAktif::class.':opsional')->name('maintenance');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('/lupa-password', [PasswordController::class, 'lupa'])->name('password.request');
    Route::post('/lupa-password', [PasswordController::class, 'kirimTautan'])->middleware('throttle:reset')->name('password.email');
});

// Tautan dari email harus bisa dibuka walaupun browser masih login.
Route::get('/reset-password', [PasswordController::class, 'formReset'])->name('password.reset');
Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:reset')->name('password.update');

Route::middleware(['auth', PastikanAdminAktif::class])->group(function () {
    Route::get('/maintenance/catat', [CatatMaintenanceController::class, 'create'])->name('maintenance.catat');
    Route::post('/maintenance/catat', [CatatMaintenanceController::class, 'store'])->middleware('throttle:20,1')->name('maintenance.simpan');
    Route::get('/akun/password', [PasswordController::class, 'ubah'])->name('akun.password');
    Route::post('/akun/password', [PasswordController::class, 'simpan'])->middleware('throttle:reset');
    Route::post('/logout', [LoginController::class, 'destroy'])->withoutMiddleware(PastikanAdminAktif::class)->name('logout');
});
