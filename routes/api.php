<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

// ==================== PUBLIC ROUTES ====================

Route::prefix('auth')->group(function () {
    
    // Register & Login
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    
    // Email Verification
    Route::post('/resend-code', [AuthController::class, 'resendCode']);
    
    // Password Reset
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    
});

// ==================== PROTECTED ROUTES ====================

Route::middleware('auth:sanctum')->group(function () {
    
    Route::prefix('auth')->group(function () {
        
        // Email Verification
        Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
        
        // User
        Route::get('/user', [AuthController::class, 'user']);
        
        // Logout
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutAll']);
        
    });
    
    // ==================== PROFILE ROUTES ====================
    
    Route::prefix('profile')->group(function () {
        
        // Get profile
        Route::get('/', [ProfileController::class, 'show']);
        
        // Update profile
        Route::put('/', [ProfileController::class, 'update']);
        
        // Change password
        Route::put('/password', [ProfileController::class, 'changePassword']);
        
        // Delete account
        Route::delete('/', [ProfileController::class, 'destroy']);
        
    });
    
});