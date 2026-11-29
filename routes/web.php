<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServerTestController;

// لا توجد واجهة أمامية: الصفحة الرئيسية تحوّل إلى لوحة التحكم (أو صفحة الدخول لغير المسجلين)
Route::get('/', function () {
    return redirect()->route('admin.dashboard');
})->name('home');

// The old Breeze dashboard view has no layout anymore; send users to the admin panel.
Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'check.user.active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';

// اختبار السيرفر — الإصدارات، قاعدة البيانات، ENV (استخدم ?key=قيمة SERVER_TEST_KEY من .env)
Route::get('/server-test', [ServerTestController::class, 'index'])->name('server.test');
