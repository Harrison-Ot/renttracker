<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TenantController;
use App\Models\Payment;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));
Route::get('/dashboard', DashboardController::class)->name('dashboard');
Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');
Route::patch('/rooms/{room}/due-date', [RoomController::class, 'updateDueDate'])->name('rooms.due-date');
Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
Route::get('/payments/{payment}/edit', fn (Payment $payment) => redirect()->route('payments.create', ['payment' => $payment->id]))->name('payments.edit');
Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
Route::patch('/payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
Route::post('/rooms/{room}/late-request', [RoomController::class, 'requestLatePayment'])->name('rooms.late-request');
Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');
Route::patch('/tenants/{tenant}', [TenantController::class, 'update'])->name('tenants.update');
Route::delete('/tenants/{tenant}', [TenantController::class, 'destroy'])->name('tenants.destroy');
Route::get('/reports/monthly', [ReportController::class, 'index'])->name('reports.monthly');
Route::get('/reports/monthly/export', [ReportController::class, 'export'])->name('reports.monthly.export');
