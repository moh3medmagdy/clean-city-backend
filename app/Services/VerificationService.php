<?php

namespace App\Services;

use App\Models\EmailVerification;
use App\Models\User;

class VerificationService
{
    public function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function createVerification(User $user): EmailVerification
    {
        EmailVerification::where('user_id', $user->id)
            ->where('is_used', false)
            ->update(['is_used' => true]);

        return EmailVerification::create([
            'user_id' => $user->id,
            'code' => $this->generateCode(),
            'expires_at' => now()->addMinutes(15),
            'is_used' => false,
        ]);
    }

    public function verifyCode(User $user, string $code): bool
    {
        $verification = EmailVerification::where('user_id', $user->id)
            ->where('code', $code)
            ->where('is_used', false)
            ->latest()
            ->first();

        if (!$verification || $verification->isExpired()) {
            return false;
        }

        $verification->markAsUsed();
        $user->markEmailAsVerified();

        return true;
    }

    public function canResend(User $user): bool
    {
        $lastCode = EmailVerification::where('user_id', $user->id)
            ->latest()
            ->first();

        return !$lastCode || $lastCode->created_at->diffInSeconds(now()) > 60;
    }
}