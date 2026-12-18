<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\LaundryController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        if (auth()->user()->isOwner()) {
            return redirect()->route('owner.dashboard');
        }

        if (auth()->user()->isStaff()) {
            return redirect()->route('staff.dashboard');
        }

        abort(403, 'Role akun tidak dikenali.');
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login',    [LoginController::class,    'showLogin'])->name('login');
    Route::post('/login',   [LoginController::class,    'login']);
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth', 'role:pemilik'])->prefix('pemilik')->name('owner.')->group(function () {
    Route::get('/dashboard', [LaundryController::class, 'ownerDashboard'])->name('dashboard');
    Route::get('/laporan', [LaundryController::class, 'report'])->name('reports');
    Route::patch('/pengadaan/{procurement}/selesai', [LaundryController::class, 'completeProcurement'])->name('procurements.complete');
});

Route::middleware(['auth', 'role:staf'])->prefix('staf')->name('staff.')->group(function () {
    Route::get('/dashboard', [LaundryController::class, 'staffDashboard'])->name('dashboard');
});

Route::middleware(['auth', 'role:pemilik,staf'])->group(function () {
    Route::post('/sesi-cuci', [LaundryController::class, 'storeWashSession'])->name('wash-sessions.store');
    Route::post('/member', [LaundryController::class, 'storeMember'])->name('members.store');
    Route::put('/member/{member}', [LaundryController::class, 'updateMember'])->name('members.update');
    Route::post('/barang-tertinggal', [LaundryController::class, 'storeLostItem'])->name('lost-items.store');
    Route::patch('/barang-tertinggal/{lostItem}', [LaundryController::class, 'claimLostItem'])->name('lost-items.claim');
    Route::post('/inventaris', [LaundryController::class, 'storeInventory'])->name('inventories.store');
    Route::patch('/inventaris/{inventory}', [LaundryController::class, 'updateInventory'])->name('inventories.update');
    Route::post('/pengadaan', [LaundryController::class, 'storeProcurement'])->name('procurements.store');
});
