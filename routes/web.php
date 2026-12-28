<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));
Route::get('/dashboard', DashboardController::class)->name('dashboard');
Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');
Route::patch('/rooms/{room}/due-date', [RoomController::class, 'updateDueDate'])->name('rooms.due-date');
Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
Route::post('/rooms/{room}/late-request', [RoomController::class, 'requestLatePayment'])->name('rooms.late-request');
