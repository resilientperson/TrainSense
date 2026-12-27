<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FuzzySimulationController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProfileController;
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

    Route::get('/lupa-kata-sandi', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/lupa-kata-sandi', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-kata-sandi/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-kata-sandi', [AuthController::class, 'resetPassword'])->name('password.update');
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
    Route::post('/catat-latihan/pratinjau', [WorkoutController::class, 'preview'])->name('workouts.preview');
    Route::post('/catat-latihan', [WorkoutController::class, 'store'])->name('workouts.store');
    Route::get('/latihan/{workout}/edit', [WorkoutController::class, 'edit'])->name('workouts.edit');
    Route::put('/latihan/{workout}', [WorkoutController::class, 'update'])->name('workouts.update');
    Route::delete('/latihan/{workout}', [WorkoutController::class, 'destroy'])->name('workouts.destroy');

    Route::get('/simulasi-fuzzy', [FuzzySimulationController::class, 'index'])->name('fuzzy.index');
    Route::post('/simulasi-fuzzy/hitung', [FuzzySimulationController::class, 'simulate'])->name('fuzzy.simulate');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/kata-sandi', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/profil/ekspor-csv', [ProfileController::class, 'exportCsv'])->name('profile.export');
    Route::delete('/profil/reset-data', [ProfileController::class, 'resetData'])->name('profile.reset');
    Route::delete('/profil/akun', [ProfileController::class, 'destroyAccount'])->name('profile.destroy');
});
