<?php

use App\Http\Controllers\LaundryController;
use App\Http\Controllers\ApiAuthController;
use Illuminate\Support\Facades\Route;
Route::post('/login', [ApiAuthController::class, 'login'])->middleware('throttle:5,1');
Route::middleware(['auth:sanctum', 'role:pemilik,staf'])->group(function () {
Route::get('/me', fn (\Illuminate\Http\Request $request) => response()->json(['data' => $request->user()]));
Route::post('/logout', [ApiAuthController::class, 'logout']);
Route::middleware(['auth:sanctum', 'role:pemilik'])->prefix('pemilik')->name('api.owner.')->group(function () {
    Route::get('/dashboard', [LaundryController::class, 'ownerDashboard'])->name('dashboard');
    Route::get('/laporan', [LaundryController::class, 'report'])->name('reports');
    Route::patch('/pengadaan/{procurement}/selesai', [LaundryController::class, 'completeProcurement'])->name('api.procurements.complete');
});

Route::middleware(['auth:sanctum', 'role:staf'])->prefix('staf')->name('api.staff.')->group(function () {
    Route::get('/dashboard', [LaundryController::class, 'staffDashboard'])->name('dashboard');
});

Route::middleware(['auth:sanctum', 'role:pemilik,staf'])->group(function () {
    Route::post('/sesi-cuci', [LaundryController::class, 'storeWashSession'])->name('api.wash-sessions.store');
    Route::post('/member', [LaundryController::class, 'storeMember'])->name('api.members.store');
    Route::put('/member/{member}', [LaundryController::class, 'updateMember'])->name('api.members.update');
    Route::post('/barang-tertinggal', [LaundryController::class, 'storeLostItem'])->name('api.lost-items.store');
    Route::patch('/barang-tertinggal/{lostItem}', [LaundryController::class, 'claimLostItem'])->name('api.lost-items.claim');
    Route::post('/inventaris', [LaundryController::class, 'storeInventory'])->name('api.inventories.store');
    Route::patch('/inventaris/{inventory}', [LaundryController::class, 'updateInventory'])->name('api.inventories.update');
    Route::post('/pengadaan', [LaundryController::class, 'storeProcurement'])->name('api.procurements.store');
});

Route::get('/member', fn () => response()->json(\App\Models\Member::latest('id')->paginate(20)));

Route::get('/sesi-cuci', fn () => response()->json(\App\Models\WashSession::latest('id')->paginate(20)));

Route::get('/inventaris', fn () => response()->json(\App\Models\Inventory::latest('id')->paginate(20)));

Route::get('/pengadaan', fn () => response()->json(\App\Models\Procurement::latest('id')->paginate(20)));

Route::get('/barang-tertinggal', fn () => response()->json(\App\Models\LostItem::latest('id')->paginate(20)));
});
