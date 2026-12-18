<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CatatMaintenanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\HardwareScanController;
use App\Http\Controllers\InkRequestController;
use App\Http\Controllers\KelolaKomputerController;
use App\Http\Controllers\KelolaPrinterController;
use App\Http\Controllers\KomputerController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\PrinterController;
use App\Http\Controllers\QrController;
use App\Http\Middleware\PastikanAdminAktif;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::view('/panduan', 'panduan.index')->name('panduan');
Route::get('/komputer', KomputerController::class)->middleware(PastikanAdminAktif::class.':opsional')->name('komputer');
Route::get('/printer', PrinterController::class)->middleware(PastikanAdminAktif::class.':opsional')->name('printer');
Route::get('/maintenance', MaintenanceController::class)->middleware(PastikanAdminAktif::class.':opsional')->name('maintenance');
Route::get('/evaluasi/komputer', [EvaluationController::class, 'komputer'])->middleware(PastikanAdminAktif::class.':opsional')->name('evaluasi.komputer');
Route::get('/evaluasi/printer', [EvaluationController::class, 'printer'])->middleware(PastikanAdminAktif::class.':opsional')->name('evaluasi.printer');
Route::get('/qr', [QrController::class, 'pindai'])->middleware(PastikanAdminAktif::class.':opsional')->name('qr.pindai');
Route::get('/qr/{serial}', [QrController::class, 'info'])->middleware([PastikanAdminAktif::class.':opsional', 'throttle:30,1'])->name('qr.info');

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
    Route::prefix('komputer')->controller(KelolaKomputerController::class)->middleware('throttle:30,1')->group(function () {
        Route::get('/tambah', 'create')->name('komputer.tambah');
        Route::post('/', 'store')->name('komputer.simpan');
        Route::get('/{id}/ubah', 'edit')->whereUuid('id')->name('komputer.ubah');
        Route::put('/{id}', 'update')->whereUuid('id')->name('komputer.perbarui');
        Route::post('/{id}/arsip', 'arsip')->whereUuid('id')->name('komputer.arsip');
        Route::post('/{id}/aktifkan', 'aktifkan')->whereUuid('id')->name('komputer.aktifkan');
    });
    Route::prefix('printer')->controller(KelolaPrinterController::class)->middleware('throttle:30,1')->group(function () {
        Route::get('/tambah', 'create')->name('printer.tambah');
        Route::post('/', 'store')->name('printer.simpan');
        Route::get('/{id}/ubah', 'edit')->whereUuid('id')->name('printer.ubah');
        Route::put('/{id}', 'update')->whereUuid('id')->name('printer.perbarui');
        Route::post('/{id}/arsip', 'arsip')->whereUuid('id')->name('printer.arsip');
        Route::post('/{id}/aktifkan', 'aktifkan')->whereUuid('id')->name('printer.aktifkan');
    });
    Route::post('/qr/cetak', [QrController::class, 'cetak'])->middleware('throttle:10,1')->name('qr.cetak');

    Route::get('/perangkat/scan', [HardwareScanController::class, 'index'])->name('hardware-scan.index');
    Route::get('/hardware-scan/cek/{serial}', [HardwareScanController::class, 'cek'])->middleware('throttle:30,1')->name('hardware-scan.cek');
    Route::post('/hardware-scan', [HardwareScanController::class, 'simpan'])->middleware('throttle:20,1')->name('hardware-scan.simpan');

    Route::get('/pengajuan-tinta', [InkRequestController::class, 'index'])->name('tinta.index');
    Route::get('/pengajuan-tinta/pdf', [InkRequestController::class, 'pdf'])->middleware('throttle:10,1')->name('tinta.pdf');

    Route::get('/akun/password', [PasswordController::class, 'ubah'])->name('akun.password');
    Route::post('/akun/password', [PasswordController::class, 'simpan'])->middleware('throttle:reset');
    Route::post('/logout', [LoginController::class, 'destroy'])->withoutMiddleware(PastikanAdminAktif::class)->name('logout');
});
