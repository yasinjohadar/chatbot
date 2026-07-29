<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServerTestController;

// الصفحة الرئيسية
Route::get('/', function () {
    return view('frontend.pages.index');
})->name('home');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'check.user.active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
require __DIR__.'/frontend.php';

// اختبار السيرفر — الإصدارات، قاعدة البيانات، ENV، الفرونتند (استخدم ?key=قيمة SERVER_TEST_KEY من .env)
Route::get('/server-test', [ServerTestController::class, 'index'])->name('server.test');
