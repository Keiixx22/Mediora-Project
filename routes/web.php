<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.landing')->name('landing');

// Protected pages
Route::view('/my-queue', 'pages.queue')->middleware('auth')->name('queue');
Route::view('/doctor', 'pages.doctor')->middleware(['auth', 'role:doctor,admin'])->name('doctor');
Route::view('/admin', 'pages.admin')->middleware(['auth', 'role:admin'])->name('admin');

// Authentication (login / register happen in the modal on the landing page)
Route::redirect('/login', '/')->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware(['guest', 'throttle:30,1'])->name('login.submit');
Route::post('/register', [AuthController::class, 'register'])
    ->middleware(['guest', 'throttle:10,1'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')->name('logout');
