<?php

use App\Modules\User\Controllers\AuthController;
use App\Modules\User\Controllers\UserController;
use App\Modules\User\Controllers\UserPermissionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| User module API routes
|--------------------------------------------------------------------------
|
| ModularServiceProvider already applies the /api prefix and the api
| middleware group, so paths here are relative to /api.
|
*/

Route::prefix('auth')->name('api.auth.')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::put('profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    });
});

Route::prefix('users')->name('api.users.')->middleware(['auth:sanctum', 'role:admin|developer'])->group(function (): void {
    Route::get('/', [UserController::class, 'index'])->name('index');
    Route::post('/', [UserController::class, 'store'])->name('store');
    Route::middleware('role:developer')->group(function (): void {
        Route::get('{user}/permissions', [UserPermissionController::class, 'show'])->name('permissions.show');
        Route::put('{user}/permissions', [UserPermissionController::class, 'update'])->name('permissions.update');
        Route::delete('{user}/permissions', [UserPermissionController::class, 'destroy'])->name('permissions.destroy');
    });
    Route::get('{user}', [UserController::class, 'show'])->name('show');
    Route::put('{user}', [UserController::class, 'update'])->name('update');
    Route::patch('{user}/role', [UserController::class, 'updateRole'])->name('role.update');
    Route::patch('{user}/password', [UserController::class, 'updatePassword'])->name('password.update');
    Route::delete('{user}', [UserController::class, 'destroy'])->name('destroy');
});
