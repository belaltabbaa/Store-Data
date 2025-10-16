<?php

use App\Http\Controllers\Api\DetailsApiController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('register', [UserController::class, 'register']);

Route::post('login', [UserController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::apiResource('details', DetailsApiController::class);
    
    Route::get('getmydetails', [DetailsApiController::class, 'myDetail']);
    
    Route::post('logout', [UserController::class, 'logout']);
});
