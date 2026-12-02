<?php

use App\Http\Controllers\Api\DetailsApiController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AllowRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:sanctum', 'active']);

Route::post('register', [UserController::class, 'register'])->middleware([AllowRegistration::class, 'throttle:6,1']);

Route::post('login', [UserController::class, 'login'])->middleware('throttle:6,1');

Route::middleware(['auth:sanctum', 'active'])->name('api.')->group(function () {

    Route::apiResource('details', DetailsApiController::class)->only('store');
    Route::middleware('IsAdmin')->group(function () {
        Route::apiResource('details', DetailsApiController::class)->except('store');
    });

    Route::get('getmydetails', [DetailsApiController::class, 'myDetail']);

    Route::post('logout', [UserController::class, 'logout']);
});
