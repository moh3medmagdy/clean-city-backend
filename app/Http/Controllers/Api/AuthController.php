<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendCodeRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Models\Company;
use App\Models\User;
use App\Services\VerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    protected VerificationService $verificationService;

    public function __construct(VerificationService $verificationService)
    {
        $this->verificationService = $verificationService;
    }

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

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Account created. Please verify your email.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
                'requires_verification' => true,
                'verification_code' => config('app.debug') ? $verification->code : null,
            ]
        ], 201);
    }

    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isVerified()) {
            return response()->json([
                'success' => false,
                'message' => 'Email already verified.',
            ], 400);
        }

        $success = $this->verificationService->verifyCode($user, $request->code);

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

    public function resendCode(ResendCodeRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->firstOrFail();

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

        return response()->json([
            'success' => true,
            'message' => 'Code sent.',
            'data' => [
                'verification_code' => config('app.debug') ? $verification->code : null,
            ]
        ]);
    }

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