<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Setting;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, OtpService $otpService): RedirectResponse
    {
        $request->authenticate();

        if (! Setting::isLoginOtpEnabled()) {
            $request->session()->regenerate();

            $defaultRoute = $request->user()?->isAdmin()
                ? route('admin.dashboard', absolute: false)
                : route('home', absolute: false);

            return redirect()->intended($defaultRoute);
        }

        $user = $request->user();
        $remember = $request->boolean('remember');
        $intended = $request->session()->pull('url.intended');

        Auth::guard('web')->logout();
        $request->session()->regenerate();

        $request->session()->put([
            'otp_pending_user_id' => $user->id,
            'otp_pending_remember' => $remember,
            'otp_pending_intended' => $intended,
        ]);

        $issued = $otpService->issueForUser($user, 'login');

        if ($issued['demo_code'] !== null) {
            $request->session()->flash('otp_demo_code', $issued['demo_code']);
        }

        return redirect()
            ->route('otp.verify')
            ->with('status', 'We sent a 6-digit verification code to '.OtpService::maskEmail($user->email).'.');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
