<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP | {{ \App\Models\Setting::siteName() }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-white text-stone-900 rm-page-enter">
    <main class="grid w-full min-h-screen lg:h-screen lg:min-h-0 lg:grid-cols-2 lg:overflow-hidden">
        <!-- LEFT: OTP FORM -->
        <section class="relative flex flex-col min-h-screen px-6 py-6 bg-white sm:px-12 lg:h-screen lg:min-h-0 lg:overflow-y-auto lg:px-14 xl:px-20">
            <header class="flex items-center justify-between">
                <a href="/" class="flex items-center gap-2.5">
                    <div class="flex items-center justify-center bg-orange-500 rounded-full h-9 w-9 shadow-sm shadow-orange-200">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 3v7a3 3 0 003 3h2a3 3 0 003-3V3M8 3v18M16 3v18M16 3c4 3 4 6 4 9h-4" />
                        </svg>
                    </div>
                    <span class="text-lg font-bold tracking-tight text-stone-900">
                        {{ \App\Models\Setting::siteName() }}<span class="text-orange-500">.</span>
                    </span>
                </a>

                <form method="POST" action="{{ route('otp.cancel') }}">
                    @csrf
                    <button type="submit" class="text-sm font-medium transition text-stone-500 hover:text-orange-600">
                        Back to Login
                    </button>
                </form>
            </header>

            <div class="flex flex-col justify-center flex-1 w-full max-w-md py-10 mx-auto lg:py-6">
                <div class="mb-7">
                    <span class="inline-flex items-center gap-2 px-3 py-1 mb-3 text-xs font-semibold tracking-wider text-orange-700 uppercase border border-orange-200 rounded-full bg-orange-50">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                        2-Step Verification
                    </span>

                    <h1 class="text-3xl font-extrabold tracking-tight text-stone-900 sm:text-4xl">
                        Enter verification code<span class="text-orange-500">.</span>
                    </h1>

                    <p class="mt-3 text-sm text-stone-500">
                        We sent a 6-digit OTP to <span class="font-semibold text-stone-700">{{ $maskedEmail }}</span>. It expires in {{ $expiresInMinutes }} minutes.
                    </p>
                </div>

                @if (session('status'))
                    <div class="px-4 py-3 mb-5 text-sm text-emerald-700 border border-emerald-200 rounded-xl bg-emerald-50" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($demoCode)
                    <div class="px-4 py-3 mb-5 text-sm border rounded-xl border-amber-200 bg-amber-50 text-amber-900" role="note">
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-700">Local / Demo Mail Fallback</p>
                        <p class="mt-1">
                            Use verification code:
                            <span class="ml-1 inline-block rounded-md bg-white px-2 py-0.5 font-mono text-base font-extrabold tracking-widest text-orange-600 border border-amber-200">{{ $demoCode }}</span>
                        </p>
                    </div>
                @endif

                <form method="POST" action="{{ route('otp.verify.store') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="otp-code" class="block mb-2 text-xs font-semibold text-stone-600">
                            6-Digit Verification Code
                        </label>
                        <input
                            id="otp-code"
                            type="text"
                            name="code"
                            value="{{ old('code') }}"
                            required
                            autofocus
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            maxlength="6"
                            pattern="[0-9]{6}"
                            placeholder="000000"
                            class="w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-3.5 text-center font-mono text-2xl font-bold tracking-[0.45em] text-stone-900 outline-none transition placeholder:text-stone-300 focus:border-orange-400 focus:bg-white focus:ring-2 focus:ring-orange-500/20"
                        >
                        @error('code')
                            <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                        class="w-full rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 px-5 py-3.5 text-sm font-semibold text-white shadow-lg shadow-orange-500/25 transition hover:from-orange-600 hover:to-amber-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2">
                        Verify &amp; Sign In
                    </button>
                </form>

                <div class="mt-6 flex items-center justify-between border-t border-stone-100 pt-5 text-xs text-stone-500">
                    <span>Didn't receive the email?</span>
                    <form method="POST" action="{{ route('otp.resend') }}" id="otp-resend-form">
                        @csrf
                        <button type="submit" id="otp-resend-btn"
                            class="font-semibold text-orange-600 transition hover:text-orange-700 disabled:cursor-not-allowed disabled:text-stone-400">
                            Resend code
                        </button>
                    </form>
                </div>
            </div>
        </section>

        <!-- RIGHT: BRANDING PANEL -->
        <aside class="relative hidden lg:flex flex-col justify-between overflow-hidden bg-gradient-to-br from-stone-950 via-stone-900 to-orange-950 p-12 text-white">
            <div class="relative z-10">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3.5 py-1 text-xs font-semibold tracking-wide text-orange-200">
                    Protected Staff Access
                </span>
                <h2 class="mt-6 text-4xl font-bold leading-tight">
                    One-time email verification keeps your restaurant operations secure.
                </h2>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-stone-300">
                    Every staff and admin sign-in is confirmed with a short-lived 6-digit code before accessing orders, menus, and financial reports.
                </p>
            </div>

            <div class="relative z-10 rounded-2xl border border-white/10 bg-white/5 p-5 backdrop-blur-md">
                <p class="text-xs font-semibold uppercase tracking-wider text-orange-300">Security Tip</p>
                <p class="mt-1.5 text-xs leading-relaxed text-stone-300">
                    Never share your verification code with anyone. Codes automatically expire after {{ $expiresInMinutes }} minutes or 5 failed attempts.
                </p>
            </div>
        </aside>
    </main>

    <script>
        (function () {
            const btn = document.getElementById('otp-resend-btn');
            const input = document.getElementById('otp-code');
            if (input) {
                input.addEventListener('input', function () {
                    this.value = this.value.replace(/\D+/g, '').slice(0, 6);
                });
            }
            if (!btn) return;
            let remaining = 30;
            btn.disabled = true;
            btn.textContent = `Resend in ${remaining}s`;
            const timer = window.setInterval(function () {
                remaining -= 1;
                if (remaining <= 0) {
                    window.clearInterval(timer);
                    btn.disabled = false;
                    btn.textContent = 'Resend code';
                    return;
                }
                btn.textContent = `Resend in ${remaining}s`;
            }, 1000);
        })();
    </script>
</body>

</html>
