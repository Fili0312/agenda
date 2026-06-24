<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DoctorController as AdminDoctorController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AgendaExceptionController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingRequestController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MedicalServiceController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShiftController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotte web
|--------------------------------------------------------------------------
| - Autenticazione semplice (login/logout).
| - Tutte le rotte dell'agenda sono protette dal middleware "auth".
*/

// Home -> agenda.
Route::redirect('/', '/agenda');

// --- Autenticazione ---
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// --- Accettazione invito (onboarding medico via link monouso) ---
Route::get('/invito/{token}', [InvitationController::class, 'show'])->name('invitation.accept');
Route::post('/invito/{token}', [InvitationController::class, 'accept'])->middleware('throttle:10,1')->name('invitation.store');

// --- Landing invito paziente: istruzioni + deep link verso l'app ---
Route::get('/invito-app/{token}', [InvitationController::class, 'showAppInvite'])->name('invitation.app');

// --- Recupero password ---
Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->middleware('throttle:6,1')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');

// --- Area protetta (medico) ---
Route::middleware(['auth', 'doctor'])->group(function () {
    // Agenda
    Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda.index');
    Route::get('/agenda/day', [AgendaController::class, 'day'])->name('agenda.day');
    Route::get('/agenda/week', [AgendaController::class, 'week'])->name('agenda.week');

    // Ricerca appuntamenti per paziente + statistiche (sola lettura)
    Route::get('/appointments/search', [ReportController::class, 'appointments'])->name('appointments.search');
    Route::get('/statistics', [ReportController::class, 'statistics'])->name('statistics.index');

    // Richieste di prenotazione dei pazienti (self-booking da confermare)
    Route::get('/requests', [BookingRequestController::class, 'index'])->name('requests.index');
    Route::post('/requests/{appointment}/confirm', [BookingRequestController::class, 'confirm'])->name('requests.confirm');
    Route::post('/requests/{appointment}/reject', [BookingRequestController::class, 'reject'])->name('requests.reject');

    // Prenotazioni
    Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::patch('/appointments/{appointment}', [AppointmentController::class, 'update'])->name('appointments.update');
    Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy');

    // Pazienti
    Route::get('/patients/search', [PatientController::class, 'search'])->name('patients.search');
    Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
    Route::post('/patients/import', [PatientController::class, 'import'])->name('patients.import');
    Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');
    Route::post('/patients/{patient}/invite', [PatientController::class, 'invite'])->name('patients.invite');
    Route::put('/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
    Route::delete('/patients/{patient}', [PatientController::class, 'destroy'])->name('patients.destroy');

    // Prestazioni
    Route::get('/services', [MedicalServiceController::class, 'index'])->name('services.index');
    Route::post('/services', [MedicalServiceController::class, 'store'])->name('services.store');
    Route::put('/services/{service}', [MedicalServiceController::class, 'update'])->name('services.update');
    Route::delete('/services/{service}', [MedicalServiceController::class, 'destroy'])->name('services.destroy');

    // Ambulatori / luoghi
    Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
    Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
    Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
    Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');

    // Turni settimanali
    Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
    Route::post('/shifts', [ShiftController::class, 'store'])->name('shifts.store');
    Route::delete('/shifts/{shift}', [ShiftController::class, 'destroy'])->name('shifts.destroy');

    // Eccezioni agenda (chiusure / orari speciali per data)
    Route::post('/exceptions', [AgendaExceptionController::class, 'store'])->name('exceptions.store');
    Route::delete('/exceptions/{exception}', [AgendaExceptionController::class, 'destroy'])->name('exceptions.destroy');
});

/*
|--------------------------------------------------------------------------
| Area amministrativa (nascosta)
|--------------------------------------------------------------------------
| Vive sotto un prefisso segreto (config admin.path / env ADMIN_PATH) e non ha
| alcun link pubblico. Login dedicato; le rotte di gestione richiedono il
| middleware "admin" (utente autenticato con ruolo admin).
*/
Route::prefix(config('admin.path'))->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

    Route::middleware('admin')->group(function () {
        Route::get('/', [AdminDoctorController::class, 'index'])->name('admin.doctors.index');
        Route::post('/doctors', [AdminDoctorController::class, 'store'])->name('admin.doctors.store');
        Route::post('/doctors/{user}/resend', [AdminDoctorController::class, 'resendInvite'])->name('admin.doctors.resend');
        Route::post('/doctors/{user}/suspend', [AdminDoctorController::class, 'suspend'])->name('admin.doctors.suspend');
        Route::post('/doctors/{user}/activate', [AdminDoctorController::class, 'activate'])->name('admin.doctors.activate');
        Route::delete('/doctors/{user}', [AdminDoctorController::class, 'destroy'])->name('admin.doctors.destroy');
    });
});
