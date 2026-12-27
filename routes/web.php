<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\WorkoutController;
use Illuminate\Support\Facades\Route;

// Halaman Publik
Route::get('/', [LandingController::class, 'index'])->name('landing');

// Autentikasi (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::post('/login/demo', [AuthController::class, 'loginDemo'])->name('login.demo');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

// Logout & Onboarding (Auth)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
});

// Halaman Utama Aplikasi (Auth + Onboarding Selesai)
Route::middleware(['auth', 'onboarding'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/catat-latihan', [WorkoutController::class, 'create'])->name('workouts.create');
    Route::post('/catat-latihan', [WorkoutController::class, 'store'])->name('workouts.store');
    Route::delete('/latihan/{workout}', [WorkoutController::class, 'destroy'])->name('workouts.destroy');

    // Placeholder sementara sebelum Fase 5 agar sidebar app.blade.php valid
    Route::get('/simulasi-fuzzy', fn () => redirect()->route('dashboard'))->name('fuzzy.index');
    Route::get('/profil', fn () => redirect()->route('dashboard'))->name('profile.edit');
});
