<?php

use App\Http\Controllers\Api\BloodApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:90,1')->controller(BloodApiController::class)->group(function () {
    Route::get('/donors', 'donors');
    Route::get('/compatibility/{group}', 'compatibility');
    Route::get('/shortages', 'shortages');
    Route::get('/hospitals', 'hospitals')->name('api.hospitals');
    Route::post('/read-message', 'read');
});
