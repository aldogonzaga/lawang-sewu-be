<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\PublicCatalogController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['ok' => true]));

Route::get('/auth/google/redirect', [AuthController::class, 'googleRedirect']);
Route::get('/auth/google/callback', [AuthController::class, 'googleCallback']);

// Public catalog & announcements
Route::get('/ticket-types', [PublicCatalogController::class, 'ticketTypes']);
Route::get('/announcements', [PublicCatalogController::class, 'announcements']);

// Midtrans Payment Notification Webhook
Route::get('/midtrans/webhook', fn () => response()->json(['ok' => true]));
Route::post('/midtrans/webhook', [MidtransWebhookController::class, 'handle']);

// Visitor Auth
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);

Route::middleware('auth.token')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Visitor Bookings
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::post('/bookings/{code}/sync-payment', [BookingController::class, 'syncPayment']);
    Route::get('/bookings/{code}', [BookingController::class, 'show']);
});

// Admin Auth & Panel API
Route::post('/admin/login', [AuthController::class, 'adminLogin']);

Route::middleware(['auth.token', 'admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard']);

    Route::get('/ticket-types', [AdminController::class, 'ticketTypes']);
    Route::post('/ticket-types', [AdminController::class, 'storeTicketType']);
    Route::put('/ticket-types/{identifier}', [AdminController::class, 'updateTicketType']);
    Route::delete('/ticket-types/{identifier}', [AdminController::class, 'destroyTicketType']);

    Route::get('/bookings', [AdminController::class, 'bookings']);
    Route::patch('/bookings/{code}/status', [AdminController::class, 'updateBookingStatus']);
    Route::delete('/bookings/{code}', [AdminController::class, 'destroyBooking']);

    Route::post('/scan', [AdminController::class, 'scan']);

    Route::get('/announcements', [AdminController::class, 'announcements']);
    Route::post('/announcements', [AdminController::class, 'storeAnnouncement']);
    Route::put('/announcements/{announcement}', [AdminController::class, 'updateAnnouncement']);
    Route::delete('/announcements/{announcement}', [AdminController::class, 'destroyAnnouncement']);
});

