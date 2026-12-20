<?php

use App\Modules\Farm\Controllers\FarmController;
use App\Modules\Farm\Controllers\HouseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Farm module API routes
|--------------------------------------------------------------------------
|
| ModularServiceProvider already applies the /api prefix and the api
| middleware group, so paths here are relative to /api.
|
*/

Route::prefix('farms')->name('api.farms.')->middleware(['auth:sanctum'])->group(function (): void {
    Route::get('/', [FarmController::class, 'index'])->name('index');
    Route::post('/', [FarmController::class, 'store'])->name('store');
    Route::get('/{farm}/houses', [HouseController::class, 'index'])->name('houses.index');
    Route::post('/{farm}/houses', [HouseController::class, 'store'])->name('houses.store');
    Route::get('/{farm}/houses/{house}', [HouseController::class, 'show'])->name('houses.show');
    Route::patch('/{farm}/houses/{house}', [HouseController::class, 'update'])->name('houses.update');
    Route::delete('/{farm}/houses/{house}', [HouseController::class, 'destroy'])->name('houses.destroy');
    Route::get('/{farm}', [FarmController::class, 'show'])->name('show');
    Route::patch('/{farm}', [FarmController::class, 'update'])->name('update');
    Route::delete('/{farm}', [FarmController::class, 'destroy'])->name('destroy');
});
