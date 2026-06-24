<?php

use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AvailabilityController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\InvitationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 — app del paziente
|--------------------------------------------------------------------------
| Autenticazione a token (Sanctum). Il tenant (medico) è ricavato dal paziente
| autenticato (patient->doctor): nessun endpoint si affida al global scope web.
*/
Route::prefix('v1')->group(function () {
    // Pubblico
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // Onboarding paziente via invito (token monouso nel link email)
    Route::get('invitations/{token}', [InvitationController::class, 'show']);
    Route::post('invitations/{token}/accept', [InvitationController::class, 'accept'])->middleware('throttle:10,1');

    // Protetto (token paziente)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::get('services', [CatalogController::class, 'services']);
        Route::get('locations', [CatalogController::class, 'locations']);
        Route::get('availability', [AvailabilityController::class, 'index']);

        Route::get('appointments', [AppointmentController::class, 'index']);
        Route::post('appointments', [AppointmentController::class, 'store'])->middleware('throttle:30,1');
        Route::delete('appointments/{id}', [AppointmentController::class, 'destroy']);
    });
});
