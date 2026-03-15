<?php

use App\Http\Controllers\MessageController;
use App\Http\Controllers\Settings;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/users');

Route::middleware(['auth'])->group(function () {
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/profile', [Settings\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [Settings\ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [Settings\ProfileController::class, 'destroy'])->name('profile.destroy');
        Route::get('/password', [Settings\PasswordController::class, 'edit'])->name('password.edit');
        Route::put('/password', [Settings\PasswordController::class, 'update'])->name('password.update');
        Route::get('/appearance', [Settings\AppearanceController::class, 'edit'])->name('appearance.edit');
        Route::put('/appearance', [Settings\AppearanceController::class, 'update'])->name('appearance.update');
    });

    Route::get('/users', [UserController::class, 'index'])->name('users.index');

    Route::get('/messages/{user}', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');
});

require __DIR__.'/auth.php';
