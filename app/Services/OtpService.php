<?php

namespace App\Services;

use App\Mail\StaffOtpMail;
use App\Models\User;
use App\Models\UserOtp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public const EXPIRY_MINUTES = 5;
    public const MAX_ATTEMPTS = 5;

    /**
     * Issue a new 6-digit OTP for the given user and send it via email.
     *
     * @return array{otp: UserOtp, mail_sent: bool, demo_code: ?string}
     */
    public function issueForUser(User $user, string $purpose = 'login'): array
    {
        UserOtp::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = UserOtp::query()->create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'code_hash' => Hash::make($plainCode),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
        ]);

        $mailSent = false;
        try {
            Mail::to($user->email)->send(new StaffOtpMail($user, $plainCode, self::EXPIRY_MINUTES));
            $mailSent = true;
        } catch (\Throwable $exception) {
            Log::warning('Failed to send staff OTP email.', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $exception->getMessage(),
            ]);
        }

        $isDemoFallback = app()->environment('local', 'testing')
            || in_array((string) config('mail.default'), ['log', 'array'], true)
            || ! $mailSent;

        return [
            'otp' => $otp,
            'mail_sent' => $mailSent,
            'demo_code' => $isDemoFallback ? $plainCode : null,
        ];
    }

    /**
     * Verify a 6-digit OTP code for the given user.
     *
     * @return array{ok: bool, message: string}
     */
    public function verify(User $user, string $code, string $purpose = 'login'): array
    {
        $normalizedCode = preg_replace('/\D+/', '', trim($code)) ?? '';

        $otp = UserOtp::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (! $otp) {
            return [
                'ok' => false,
                'message' => 'No active verification code found. Please request a new code.',
            ];
        }

        if ($otp->isExpired()) {
            $otp->update(['consumed_at' => now()]);

            return [
                'ok' => false,
                'message' => 'This verification code has expired. Please request a new code.',
            ];
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            $otp->update(['consumed_at' => now()]);

            return [
                'ok' => false,
                'message' => 'Too many incorrect attempts. Please request a new verification code.',
            ];
        }

        if ($normalizedCode === '' || ! Hash::check($normalizedCode, $otp->code_hash)) {
            $otp->increment('attempts');

            $remaining = max(0, self::MAX_ATTEMPTS - ($otp->attempts));
            $message = $remaining > 0
                ? "Invalid verification code. {$remaining} attempt(s) remaining."
                : 'Too many incorrect attempts. Please request a new verification code.';

            if ($remaining === 0) {
                $otp->update(['consumed_at' => now()]);
            }

            return [
                'ok' => false,
                'message' => $message,
            ];
        }

        $otp->update(['consumed_at' => now()]);

        return [
            'ok' => true,
            'message' => 'Verification successful.',
        ];
    }

    public static function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible . str_repeat('*', max(2, mb_strlen($local) - mb_strlen($visible))) . '@' . $domain;
    }
}
