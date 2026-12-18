<?php

use App\Modules\Company\Controllers\CompanyController;
use Illuminate\Support\Facades\Route;

Route::prefix('companies')
    ->name('api.companies.')
    ->middleware(['auth:sanctum', 'role:developer'])
    ->group(function (): void {
        Route::get('/', [CompanyController::class, 'index'])->name('index');
        Route::post('/', [CompanyController::class, 'store'])->name('store');
    });
