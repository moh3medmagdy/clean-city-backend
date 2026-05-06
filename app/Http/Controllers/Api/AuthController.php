<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendCodeRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Mail\ResetPasswordMail;
use App\Mail\VerificationCodeMail;
use App\Models\Company;
use App\Models\User;
use App\Services\VerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    protected VerificationService $verificationService;

    public function __construct(VerificationService $verificationService)
    {
        $this->verificationService = $verificationService;
    }

    // ==================== REGISTER ====================

    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'city' => $validated['city'],
            'district' => $validated['district'] ?? null,
            'points' => 0,
            'level' => 1,
        ]);

        if ($validated['role'] === 'company') {
            Company::create([
                'user_id' => $user->id,
                'name' => $validated['company_name'],
                'license_number' => $validated['license_number'],
                'description' => $validated['company_description'] ?? null,
                'coverage_areas' => $validated['coverage_areas'] ?? [],
                'contact_person' => $validated['name'],
                'contact_phone' => $validated['phone'],
                'address' => $validated['company_address'] ?? null,
            ]);

            $user->load('company');
        }

        $verification = $this->verificationService->createVerification($user);

        // ✅ Send email
        Mail::to($user->email)->send(new VerificationCodeMail($verification->getAttribute('code'), $user->name));

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Account created. Please check your email for verification code.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
                'requires_verification' => true,
                'verification_code' => config('app.debug') ? $verification->getAttribute('code') : null,
            ]
        ], 201);
    }

    // ==================== VERIFY EMAIL ====================

    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isVerified()) {
            return response()->json([
                'success' => false,
                'message' => 'Email already verified.',
            ], 400);
        }

        // Use input() instead of magic property
        $code = $request->input('code');
        $success = $this->verificationService->verifyCode($user, $code);

        if (!$success) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired code.',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Email verified successfully.',
            'data' => [
                'user' => new UserResource($user->fresh()),
            ]
        ]);
    }

    // ==================== RESEND CODE ====================

    public function resendCode(ResendCodeRequest $request): JsonResponse
    {
        // Use input() instead of magic property
        $email = $request->input('email');
        $user = User::where('email', $email)->firstOrFail();

        if ($user->isVerified()) {
            return response()->json([
                'success' => false,
                'message' => 'Email already verified.',
            ], 400);
        }

        if (!$this->verificationService->canResend($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Please wait before requesting new code.',
            ], 429);
        }

        $verification = $this->verificationService->createVerification($user);

        // ✅ Send email
        Mail::to($user->email)->send(new VerificationCodeMail($verification->getAttribute('code'), $user->name));

        return response()->json([
            'success' => true,
            'message' => 'Code sent. Please check your email.',
            'data' => [
                'verification_code' => config('app.debug') ? $verification->getAttribute('code') : null,
            ]
        ]);
    }

    // ==================== LOGIN ====================

    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => "Account is {$user->status}.",
            ], 403);
        }

        if (isset($validated['role']) && $user->role !== $validated['role']) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid login portal.',
            ], 403);
        }

        if ($user->isCompany()) {
            $user->load('company');
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
                'requires_verification' => !$user->isVerified(),
            ]
        ]);
    }

    // ==================== FORGOT PASSWORD ====================

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $email = $request->input('email');
        $user = User::where('email', $email)->firstOrFail();

        // Generate token
        $token = Str::random(64);

        // Save token
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        // Build reset URL (Frontend URL)
        $resetUrl = config('app.frontend_url', 'http://localhost:3000') 
            . '/reset-password?token=' . $token 
            . '&email=' . urlencode($user->email);

        // ✅ Send email
        Mail::to($user->email)->send(new ResetPasswordMail($token, $user->name, $resetUrl));

        return response()->json([
            'success' => true,
            'message' => 'Password reset link sent to your email.',
        ]);
    }

    // ==================== RESET PASSWORD ====================

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $email = $request->input('email');
        $token = $request->input('token');

        // Find token
        $resetRecord = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->first();

        if (!$resetRecord) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid reset token.',
            ], 400);
        }

        // Check if token expired (60 minutes)
        if (now()->diffInMinutes($resetRecord->created_at) > 60) {
            return response()->json([
                'success' => false,
                'message' => 'Reset token expired.',
            ], 400);
        }

        // Verify token
        if (!Hash::check($token, $resetRecord->token)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid reset token.',
            ], 400);
        }

        // Update password
        $user = User::where('email', $email)->firstOrFail();
        $user->update([
            'password' => Hash::make($request->input('password')),
        ]);

        // Delete token
        DB::table('password_reset_tokens')
            ->where('email', $email)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully. Please login.',
        ]);
    }

    // ==================== LOGOUT ====================

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out.',
        ]);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out from all devices.',
        ]);
    }

    // ==================== GET USER ====================

    public function user(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isCompany()) {
            $user->load('company');
        }

        return response()->json([
            'success' => true,
            'data' => [
                'user' => new UserResource($user),
            ]
        ]);
    }
}