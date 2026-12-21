<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeskController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueueDisplayController;
use App\Http\Controllers\AnalyticsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PatientController::class, 'landing'])->name('landing');
Route::get('/doctors/{doctor}', [PatientController::class, 'showDoctor'])->name('doctors.show');
Route::get('/queue-display', [QueueDisplayController::class, 'index'])->name('queue-display');
Route::get('/queue-display/data', [QueueDisplayController::class, 'data'])->name('queue-display.data');

// Authentication: login / register happen in the modal on the landing page.
Route::redirect('/login', '/?login=1')->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware(['guest', 'throttle:30,1'])->name('login.submit');
Route::post('/register', [AuthController::class, 'register'])
    ->middleware(['guest', 'throttle:10,1'])->name('register.submit');


// Step 2 of login / register: the 6-digit code that was emailed.
Route::middleware('guest')->prefix('verify-otp')->controller(AuthController::class)->group(function () {
    Route::get('/', 'showOtp')->name('otp.show');
    Route::post('/', 'verifyOtp')->middleware('throttle:10,1')->name('otp.verify');
    Route::post('/resend', 'resendOtp')->middleware('throttle:5,1')->name('otp.resend');
    Route::post('/cancel', 'cancelOtp')->name('otp.cancel');
});

Route::middleware('auth')->group(function () {
    Route::get('/home', fn () => redirect()->route(auth()->user()->homeRoute()));
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:patient')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
        Route::delete('/profile/avatar', [ProfileController::class, 'deleteAvatar'])->name('profile.avatar.delete');
        Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
        Route::get('/my-queue', [PatientController::class, 'queue'])->name('queue');
        Route::get('/book/{doctor}', [PatientController::class, 'confirm'])->name('book');
        Route::post('/book/{doctor}', [PatientController::class, 'book']);
        Route::get('/appointments/{appointment}/status', [PatientController::class, 'status'])->name('appointment.status');
        Route::post('/appointments/{appointment}/cancel', [PatientController::class, 'cancel'])->name('appointment.cancel');
        Route::get('/appointments/{appointment}/ticket', [PatientController::class, 'ticket'])->name('appointment.ticket');
        Route::get('/appointments/{appointment}/result', [PatientController::class, 'result'])->name('appointment.result');
    });

    Route::middleware('role:doctor')->prefix('doctor')->group(function () {
        Route::get('/', [DoctorController::class, 'index'])->name('doctor');
        Route::get('/queue-data', [DoctorController::class, 'queueData'])->name('doctor.queue-data');
        Route::post('/next', [DoctorController::class, 'next'])->name('doctor.next');
        Route::post('/appointments/{appointment}', [DoctorController::class, 'update'])->name('doctor.update');
        Route::post('/appointments/{appointment}/notes', [DoctorController::class, 'saveNotes'])->name('doctor.notes');
        Route::get('/patients/{user}', [DoctorController::class, 'patientHistory'])->name('doctor.patient');
        Route::get('/settings', [DoctorController::class, 'settings'])->name('doctor.settings');
        Route::post('/schedule', [DoctorController::class, 'saveSchedule'])->name('doctor.schedule');
        Route::post('/leave', [DoctorController::class, 'addLeave'])->name('doctor.leave');
        Route::delete('/leave/{leave}', [DoctorController::class, 'deleteLeave'])->name('doctor.leave.delete');
        Route::post('/profile', [DoctorController::class, 'saveProfile'])->name('doctor.profile');
        Route::post('/password', [DoctorController::class, 'savePassword'])->name('doctor.password');
    });

    Route::middleware('role:admin,staff')->prefix('desk')->group(function () {
        Route::get('/', [DeskController::class, 'index'])->name('desk');
        Route::get('/check-in', [DeskController::class, 'scanner'])->name('desk.scanner');
        Route::post('/check-in', [DeskController::class, 'checkIn'])->middleware('throttle:60,1')->name('desk.checkin');
        Route::post('/walk-in', [DeskController::class, 'walkIn'])->name('desk.walkin');
        Route::post('/appointments/{appointment}', [DeskController::class, 'update'])->name('desk.update');
    });

    Route::get('/admin/analytics', AnalyticsController::class)->middleware('role:admin')->name('admin.analytics');

    Route::middleware('role:admin')->prefix('admin')->controller(AdminController::class)->group(function () {
        Route::get('/', 'index')->name('admin');
        Route::post('/departments/{department?}', 'saveDepartment')->name('admin.department');
        Route::delete('/departments/{department}', 'deleteDepartment')->name('admin.department.delete');
        Route::post('/doctors/{doctor?}', 'saveDoctor')->name('admin.doctor');
        Route::delete('/doctors/{doctor}', 'deleteDoctor')->name('admin.doctor.delete');
        Route::post('/doctors/{doctor}/leave', 'addLeave')->name('admin.leave');
        Route::post('/patients/{user}', 'savePatient')->name('admin.patient');
        Route::delete('/patients/{user}', 'deletePatient')->name('admin.patient.delete');
    });
});
