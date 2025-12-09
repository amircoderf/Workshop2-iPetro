<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\FinRemController;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/', function () {
    return redirect()->route('login'); 
});

Route::get('/welcome', function () {
    return view('welcome');
});

Route::get('/login', [UserController::class, 'showLogin'])->name('login');
Route::post('/login', [UserController::class, 'login']);

// Route::get('/generate-report', function () {
//     return view('finrem');
// });

Route::get('/generate-report', [FinRemController::class, 'showFinRem'])->name('generate-report');
Route::get('/inspection/{id}', [FinRemController::class, 'showReportDetails'])->name('inspection.details');
Route::post('/store-photo-report', [FinRemController::class, 'storePhotoReport']);
Route::post('/delete-photo-report', [FinRemController::class, 'deletePhotoReport']);
Route::post('/update-photo-editor', [FinRemController::class, 'updatePhotoFromEditor']);
