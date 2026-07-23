<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UploadController;

Route::get('/', function () {
    return view('welcome');
});


Route::get(
    '/uploads',
    [UploadController::class, 'index']
)->name('uploads.index');

Route::post(
    '/uploads',
    [UploadController::class, 'store']
)->name('uploads.store');

Route::get(
    '/uploads/{upload}',
    [UploadController::class, 'show']
)->name('uploads.show');
