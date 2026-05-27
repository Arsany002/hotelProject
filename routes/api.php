<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\RoomController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/rooms', [RoomController::class, 'index']);
Route::get('/show_room/{id}', [RoomController::class, 'show']);
Route::post('/delete_room/{id}', [RoomController::class, 'delete']);
Route::post('/add_room', [RoomController::class, 'add']);
Route::post('/update_room/{id}', [RoomController::class, 'update']);
