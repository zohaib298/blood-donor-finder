<?php

use App\Http\Controllers\BloodRequestController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonorCardController;
use App\Http\Controllers\DonorSearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DonorSearchController::class, 'home'])->name('home');
Route::get('/donors', [DonorSearchController::class, 'index'])->name('donors');

Route::get('/ask', [BloodRequestController::class, 'create'])->name('ask');
Route::post('/ask', [BloodRequestController::class, 'store'])->middleware('throttle:10,1')->name('ask.store');
Route::post('/ask/read', [BloodRequestController::class, 'read'])->middleware('throttle:20,1')->name('ask.read');
Route::get('/ask/{token}', [BloodRequestController::class, 'show'])->name('ask.show');
Route::get('/ask/{token}/replies', [BloodRequestController::class, 'replies'])->name('ask.replies');
Route::post('/ask/{token}/confirm', [BloodRequestController::class, 'confirm'])->name('ask.confirm');
Route::delete('/ask/{token}', [BloodRequestController::class, 'close'])->name('ask.close');

Route::get('/messages', [ContactController::class, 'index'])->name('messages');
Route::get('/contact/{key}', [ContactController::class, 'show'])->name('contact');
Route::post('/contact/{key}', [ContactController::class, 'send'])->middleware('throttle:20,1')->name('contact.send');

Route::get('/give', [DonorCardController::class, 'show'])->name('give');
Route::post('/give', [DonorCardController::class, 'store'])->middleware('throttle:10,1')->name('give.store');
Route::post('/give/offer/{token}', [DonorCardController::class, 'offer'])->name('give.offer');
Route::post('/give/donated', [DonorCardController::class, 'donated'])->name('give.donated');
Route::get('/give/reminder.ics', [DonorCardController::class, 'reminder'])->name('give.reminder');
Route::post('/give/pause', [DonorCardController::class, 'pause'])->name('give.pause');
Route::delete('/give', [DonorCardController::class, 'destroy'])->name('give.destroy');

Route::get('/dashboard', DashboardController::class)->name('dashboard');
Route::view('/developers', 'developers')->name('developers');
