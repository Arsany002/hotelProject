<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\HomeController;

Route::get('/', [HomeController::class, 'index']); // Assuming your landing page
Route::get('/room_details/{id}', [HomeController::class, 'room_details']);
Route::post('/add_booking/{id}', [HomeController::class, 'add_booking']);
Route::post('/submit_contact', [HomeController::class, 'submit_contact']);


// --- ADMIN ROUTES (Protected by 'admin' middleware) ---
Route::middleware(['admin'])->group(function () {

    // Dashboard
    Route::get('/home', [AdminController::class, 'index'])->name('home');

    // Room Management
    Route::get('/create_room', [AdminController::class, 'create_room']);
    Route::post('/add_room', [AdminController::class, 'add_room']);
    Route::get('/view_room', [AdminController::class, 'view_room']);
    Route::post('/delete_room/{id}', [AdminController::class, 'delete_room']);
    Route::get('/show_room/{id}', [AdminController::class, 'show_room']);
    Route::get('/edit_room/{id}', [AdminController::class, 'edit_room']);
    Route::post('/update_room/{id}', [AdminController::class, 'update_room']);

    // Booking Management
    Route::get('/bookings', [AdminController::class, 'bookings']);
    Route::get('/approve_booking/{id}', [AdminController::class, 'approve_booking']);
    Route::get('/reject_booking/{id}', [AdminController::class, 'reject_booking']);
    Route::get('/delete_booking/{id}', [AdminController::class, 'delete_booking']);

    // Gallery Management
    Route::get('/galleries', [AdminController::class, 'galleries']);
    Route::post('/add_gallery', [AdminController::class, 'add_gallery']);
    Route::post('/delete_gallery/{id}', [AdminController::class, 'delete_gallery']);

    // Communication/Messages
    Route::get('/messages', [AdminController::class, 'messages']);
    Route::get('/send_email/{id}', [AdminController::class, 'send_email']);
    Route::post('/mail/{id}', [AdminController::class, 'mail']);
});