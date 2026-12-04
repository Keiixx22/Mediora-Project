<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.landing')->name('landing');
Route::view('/my-queue', 'pages.queue')->name('queue');
Route::view('/doctor', 'pages.doctor')->name('doctor');
Route::view('/admin', 'pages.admin')->name('admin');
