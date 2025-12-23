<?php

use App\Http\Controllers\SpaceController;
use App\Http\Controllers\BookingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Public routes - Spaces listing
Route::prefix('spaces')->group(function () {
    Route::get('/', [SpaceController::class, 'index']);
    Route::get('/types', [SpaceController::class, 'types']);
    Route::get('/{space}', [SpaceController::class, 'show']);
    Route::get('/{space}/schedule', [SpaceController::class, 'schedule']);
    Route::post('/{space}/check-availability', [SpaceController::class, 'checkAvailability']);
});

// Protected routes - require JWT authentication
Route::middleware('jwt.validate')->group(function () {
    // Space management (admin)
    Route::prefix('spaces')->group(function () {
        Route::post('/', [SpaceController::class, 'store']);
        Route::put('/{space}', [SpaceController::class, 'update']);
        Route::delete('/{space}', [SpaceController::class, 'destroy']);
    });

    // Bookings
    Route::prefix('bookings')->group(function () {
        Route::get('/', [BookingController::class, 'index']);
        Route::post('/', [BookingController::class, 'store']);
        Route::get('/statistics', [BookingController::class, 'statistics']);
        Route::get('/{booking}', [BookingController::class, 'show']);
        Route::put('/{booking}', [BookingController::class, 'update']);
        Route::post('/{booking}/cancel', [BookingController::class, 'cancel']);
        Route::delete('/{booking}', [BookingController::class, 'destroy']);
    });
});
