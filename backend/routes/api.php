<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\BookLoanController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Login and Health are public endpoints. All other endpoints strictly require
| a valid Laravel Sanctum Bearer token.
|
*/

// Public Health Probe
Route::get('/health', [HealthController::class, 'check']);

// Public Authentication Endpoint
Route::post('/login', [AuthController::class, 'login']);

// Protected Endpoints (Requires Sanctum Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);
    
    // CRUD Book Resource
    Route::apiResource('books', BookController::class);

    // Book Loans (Borrow & Return)
    Route::get('/loans', [BookLoanController::class, 'index']);
    Route::post('/books/{book}/borrow', [BookLoanController::class, 'borrow']);
    Route::post('/loans/{loan}/return', [BookLoanController::class, 'returnBook']);
});
