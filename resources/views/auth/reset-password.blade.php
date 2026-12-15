<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | {{ \App\Models\Setting::siteName() }}</title>
    @include('partials.favicon')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-white text-stone-900 rm-page-enter">
    <main class="grid w-full min-h-screen lg:h-screen lg:min-h-0 lg:grid-cols-2 lg:overflow-hidden">
        <!-- LEFT: RESET PASSWORD FORM -->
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

                <a href="{{ route('login') }}" class="text-sm font-medium transition text-stone-500 hover:text-orange-600">
                    Back to Login
                </a>
            </header>

            <div class="flex flex-col justify-center flex-1 w-full max-w-md py-10 mx-auto lg:py-6">
                <div class="mb-7">
                    <span class="inline-flex items-center gap-2 px-3 py-1 mb-3 text-xs font-semibold tracking-wider text-orange-700 uppercase border border-orange-200 rounded-full bg-orange-50">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                        Set New Password
                    </span>

                    <h1 class="text-3xl font-extrabold tracking-tight text-stone-900 sm:text-4xl">
                        Reset your password<span class="text-orange-500">.</span>
                    </h1>

                    <p class="mt-3 text-sm text-stone-500">
                        Choose a strong new password for your {{ \App\Models\Setting::siteName() }} account.
                    </p>
                </div>

                <form method="POST" action="{{ route('password.store') }}" id="reset-password-form" class="space-y-4">
                    @csrf

                    <input type="hidden" name="token" value="{{ $request->route('token') }}">

                    <div>
                        <label for="email" class="block mb-2 text-xs font-semibold text-stone-600">
                            Email Address
                        </label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email', $request->email) }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="Enter your email address"
                            class="w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-3.5 text-sm text-stone-900 outline-none transition placeholder:text-stone-400 focus:border-orange-400 focus:bg-white focus:ring-4 focus:ring-orange-500/15 @error('email') border-red-400 @enderror"
                        >
                        @error('email')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block mb-2 text-xs font-semibold text-stone-600">
                            New Password
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                autocomplete="new-password"
                                placeholder="Enter new password"
                                class="w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-3.5 pr-12 text-sm text-stone-900 outline-none transition placeholder:text-stone-400 focus:border-orange-400 focus:bg-white focus:ring-4 focus:ring-orange-500/15 @error('password') border-red-400 @enderror"
                            >
                            <button type="button" data-password-toggle="password" aria-label="Show password" aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-stone-400 hover:text-orange-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block mb-2 text-xs font-semibold text-stone-600">
                            Confirm Password
                        </label>
                        <div class="relative">
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                required
                                autocomplete="new-password"
                                placeholder="Confirm new password"
                                class="w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-3.5 pr-12 text-sm text-stone-900 outline-none transition placeholder:text-stone-400 focus:border-orange-400 focus:bg-white focus:ring-4 focus:ring-orange-500/15 @error('password_confirmation') border-red-400 @enderror"
                            >
                            <button type="button" data-password-toggle="password_confirmation" aria-label="Show password" aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-stone-400 hover:text-orange-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </button>
                        </div>
                        @error('password_confirmation')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        id="reset-submit-btn"
                        class="group mt-2 flex w-full items-center justify-center gap-2 rounded-xl bg-orange-500 px-5 py-3.5 text-sm font-semibold text-white shadow-sm shadow-orange-200 transition duration-200 hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-70"
                    >
                        <span id="reset-btn-default" class="inline-flex items-center gap-2">
                            <span>Reset Password</span>
                            <svg class="w-4 h-4 transition group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                            </svg>
                        </span>
                        <span id="reset-btn-loading" class="hidden items-center gap-2">
                            <svg class="h-4 w-4 animate-spin text-white" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                            </svg>
                            <span>Updating password...</span>
                        </span>
                    </button>
                </form>
            </div>

            <footer class="pt-4 mt-auto">
                <p class="text-center text-[11px] text-stone-400 lg:text-left">
                    © {{ date('Y') }} {{ \App\Models\Setting::siteName() }}. All rights reserved.
                </p>
            </footer>
        </section>

        <!-- RIGHT: IMAGE SPACE -->
        <section class="relative hidden overflow-hidden bg-orange-50 lg:block">
            <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1400&q=85"
                alt="Restaurant Interior" class="absolute inset-0 z-0 object-cover w-full h-full">
            <x-auth-visual />
        </section>
    </main>

    <x-auth-transition />

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(this.dataset.passwordToggle);
                if (!input) return;
                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                this.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                this.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            });
        });

        (function () {
            const form = document.getElementById('reset-password-form');
            const btn = document.getElementById('reset-submit-btn');
            const def = document.getElementById('reset-btn-default');
            const load = document.getElementById('reset-btn-loading');

            const setLoading = (isLoading) => {
                if (!btn || !def || !load) return;
                btn.disabled = isLoading;
                def.classList.toggle('hidden', isLoading);
                load.classList.toggle('hidden', !isLoading);
                load.classList.toggle('inline-flex', isLoading);
            };

            form?.addEventListener('submit', () => {
                if (form.checkValidity()) setLoading(true);
            });
            window.addEventListener('pageshow', () => setLoading(false));
        })();
    </script>
</body>

</html>
