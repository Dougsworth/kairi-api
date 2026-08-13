<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\FlightController;
use App\Http\Controllers\ItineraryController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

/*
 * Reads are public: a shared trip link has to open for someone with no app
 * installed, and the vendor directory is what the marketing site shows.
 *
 * Writes need a token. Everything behind auth:sanctum either costs real money
 * per call (the AI planner, flight booking) or changes stored data. Issue the
 * tokens with `php artisan kairi:token "mobile app"`.
 */

$limits = config('kairi.rate_limits');

Route::get('/', [ServiceController::class, 'index']);
Route::get('/health', [ServiceController::class, 'health']);

Route::prefix('v1')->group(function () use ($limits) {

    // ---- Public reads ----

    Route::get('/places', [ChatController::class, 'places']);
    Route::get('/itineraries', [ItineraryController::class, 'index']);
    Route::get('/itineraries/{id}', [ItineraryController::class, 'show']);
    Route::get('/itineraries/{id}/calendar', [ItineraryController::class, 'calendar']);
    Route::get('/trips/{id}', [TripController::class, 'show']);
    Route::get('/vendors', [VendorController::class, 'index']);

    // ---- Authenticated writes ----

    Route::middleware('auth:sanctum')->group(function () use ($limits) {
        // Discovery & AI — each of these spends money with MiniMax.
        Route::post('/chat', ChatController::class)->middleware("throttle:{$limits['chat']},1");
        Route::post('/extract', [PlanController::class, 'extract'])->middleware("throttle:{$limits['extract']},1");
        Route::post('/plan', [PlanController::class, 'store'])->middleware("throttle:{$limits['plan']},1");

        // Flights (Duffel sandbox).
        Route::post('/flights/search', [FlightController::class, 'search'])->middleware("throttle:{$limits['flights']},1");
        Route::post('/flights/book', [FlightController::class, 'book'])->middleware("throttle:{$limits['flights']},1");

        // Trips.
        Route::post('/trips/confirm', [TripController::class, 'confirm'])->middleware("throttle:{$limits['confirm']},1");

        // Vendors & leads.
        Route::post('/vendors', [VendorController::class, 'store'])->middleware("throttle:{$limits['vendors']},1");
        Route::post('/vendors/{id}/contact', [VendorController::class, 'contact'])->middleware("throttle:{$limits['contact']},1");
    });
});
