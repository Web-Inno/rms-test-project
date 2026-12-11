<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OtpVerificationController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your verification session has expired. Please sign in again.',
            ]);
        }

        return view('auth.verify-otp', [
            'maskedEmail' => OtpService::maskEmail($user->email),
            'expiresInMinutes' => OtpService::EXPIRY_MINUTES,
            'demoCode' => $request->session()->get('otp_demo_code'),
        ]);
    }

    public function verify(Request $request, OtpService $otpService): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your verification session has expired. Please sign in again.',
            ]);
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Please enter the 6-digit verification code.',
            'code.digits' => 'The verification code must be exactly 6 digits.',
        ]);

        $result = $otpService->verify($user, $validated['code'], 'login');

        if (! $result['ok']) {
            return back()
                ->withErrors(['code' => $result['message']])
                ->withInput();
        }

        $remember = (bool) $request->session()->pull('otp_pending_remember', false);
        $intended = $request->session()->pull('otp_pending_intended');
        $request->session()->forget('otp_pending_user_id');

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $defaultRoute = $user->isAdmin()
            ? route('admin.dashboard', absolute: false)
            : route('home', absolute: false);

        if (is_string($intended) && $intended !== '') {
            return redirect()->to($intended);
        }

        return redirect()->to($defaultRoute);
    }

    public function resend(Request $request, OtpService $otpService): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your verification session has expired. Please sign in again.',
            ]);
        }

        $issued = $otpService->issueForUser($user, 'login');

        if ($issued['demo_code'] !== null) {
            $request->session()->flash('otp_demo_code', $issued['demo_code']);
        }

        return redirect()
            ->route('otp.verify')
            ->with('status', 'A new 6-digit verification code has been sent to '.OtpService::maskEmail($user->email).'.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget([
            'otp_pending_user_id',
            'otp_pending_remember',
            'otp_pending_intended',
        ]);

        return redirect()->route('login');
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('otp_pending_user_id');
        if (! $userId) {
            return null;
        }

        return User::query()->find($userId);
    }
}
