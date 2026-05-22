<?php

use App\Http\Controllers\Api\AiToolsController;
use App\Http\Controllers\Api\ChatController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| Public chat proxy
|--------------------------------------------------------------------------
| The browser calls /api/chat. This controller forwards the request to the
| Python AI microservice using a server-side token, so the Gemini key and
| service token never reach the browser.
*/
Route::post('/chat', [ChatController::class, 'chat'])
    ->middleware('throttle:60,1');

/*
|--------------------------------------------------------------------------
| AI tool endpoints (internal — called by the Python microservice)
|--------------------------------------------------------------------------
| These power Gemini function calling: the model calls these to check
| availability, get prices, search rooms, and create bookings.
| Protected by a shared service token. Booking creation is idempotent via
| the `Idempotency-Key` header.
*/
Route::prefix('ai/tools')
    ->middleware(['service.token'])
    ->group(function () {
        Route::post('/search-rooms',  [AiToolsController::class, 'searchRooms']);
        Route::post('/availability',  [AiToolsController::class, 'availability']);
        Route::post('/price',         [AiToolsController::class, 'price']);
        Route::post('/bookings',      [AiToolsController::class, 'createBooking']);
        Route::get('/bookings/{reference}', [AiToolsController::class, 'lookupBooking']);
    });
