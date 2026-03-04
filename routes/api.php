<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// File upload routes moved to web.php for session-based authentication

Route::middleware('auth:sanctum')->prefix('1c')->group(function () {
    Route::post('/schedule/sync', [\App\Http\Controllers\Api\OneCScheduleController::class, 'syncSchedule']);
    Route::post('/mappings/sync', [\App\Http\Controllers\Api\OneCScheduleController::class, 'syncMappings']);
});
