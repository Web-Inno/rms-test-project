<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | RestoMenu</title>
    @include('partials.favicon')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-white text-slate-900 rm-page-enter">

    <main class="grid w-full min-h-screen lg:h-screen lg:min-h-0 lg:grid-cols-2 lg:overflow-hidden">

        <!-- LEFT: REGISTER FORM -->
        <section
            class="relative flex flex-col min-h-screen px-6 py-6 bg-white sm:px-12 lg:h-screen lg:min-h-0 lg:overflow-y-auto lg:px-14 xl:px-20">

            <!-- HEADER -->
            <header class="flex items-center justify-between">

                <a href="/" class="flex items-center gap-2.5">

                    <div class="flex items-center justify-center bg-blue-500 rounded-full h-9 w-9">

                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 3v7a3 3 0 003 3h2a3 3 0 003-3V3M8 3v18M16 3v18M16 3c4 3 4 6 4 9h-4" />
                        </svg>

                    </div>

                    <span class="text-lg font-bold tracking-tight">
                        RestoMenu<span class="text-blue-500">.</span>
                    </span>

                </a>

                <nav class="flex items-center gap-6 text-sm">

                    <a href="/" class="transition text-slate-400 hover:text-blue-500">
                        Home
                    </a>

                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" data-page-transition
                            class="font-medium transition text-slate-600 hover:text-blue-500">
                            Login
                        </a>
                    @endif

                </nav>

            </header>


            <!-- REGISTER CONTENT -->
            <div class="flex flex-col justify-center flex-1 w-full max-w-md py-6 mx-auto lg:py-3">

                <!-- HEADING -->
                <div class="mb-6">

                    <p class="mb-3 text-xs font-semibold tracking-widest uppercase text-slate-400">
                        Start for free
                    </p>

                    <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">
                        Create new account<span class="text-blue-500">.</span>
                    </h1>

                    <p class="mt-3 text-sm text-slate-400">

                        Return to
                        <a href="{{ route('admin.dashboard') }}" data-page-transition
                            class="font-semibold text-blue-500 hover:text-blue-700">
                            Dashboard
                        </a>

                    </p>

                </div>

                @if (session('status'))
                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700" role="status">
                        {{ session('status') }}
                    </div>
                @endif


                <!-- REGISTER FORM -->
                <form method="POST" action="{{ route('register') }}">

                    @csrf


                    <!-- NAME -->
                    <div class="mb-3">

                        <label for="name" class="block mb-2 text-xs font-semibold text-slate-600">
                            Full Name
                        </label>

                        <input id="name" type="text" name="name" value="{{ old('name') }}" required
                            autofocus autocomplete="name" placeholder="Enter your full name"
                            class="w-full rounded-xl border border-transparent
                               bg-[#f3f6fa] px-4 py-3 text-sm text-slate-800
                               outline-none transition placeholder:text-slate-400
                               focus:border-blue-400 focus:bg-white
                               focus:ring-4 focus:ring-blue-100
                               @error('name') border-red-400 @enderror">

                        @error('name')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror

                    </div>


                    <!-- EMAIL -->
                    <div class="mb-3">

                        <label for="email" class="block mb-2 text-xs font-semibold text-slate-600">
                            Email Address
                        </label>

                        <input id="email" type="email" name="email" value="{{ old('email') }}" required
                            autocomplete="username" placeholder="Enter your email address"
                            class="w-full rounded-xl border border-transparent
                               bg-[#f3f6fa] px-4 py-3 text-sm text-slate-800
                               outline-none transition placeholder:text-slate-400
                               focus:border-blue-400 focus:bg-white
                               focus:ring-4 focus:ring-blue-100
                               @error('email') border-red-400 @enderror">

                        @error('email')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror

                    </div>


                    <!-- ROLE -->
                    <div class="mb-3">
                        @php
                            $roleOptions = [
                                'user' => 'Staff / User',
                                'admin' => 'Admin',
                            ];
                            $selectedRole = old('role', 'user');
                            $selectedRoleLabel = $roleOptions[$selectedRole] ?? 'Staff / User';
                        @endphp
                        <label id="role_label" class="block mb-2 text-xs font-semibold text-stone-600">
                            Account Role
                        </label>
                        <div class="relative" data-orange-select>
                            <input id="role" type="hidden" name="role" value="{{ $selectedRole }}" data-orange-select-input>
                            <button
                                type="button"
                                aria-labelledby="role_label"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                data-orange-select-trigger
                                class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-left text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-400 focus:bg-white focus:ring-4 focus:ring-orange-500/15 @error('role') border-red-400 @enderror"
                            >
                                <span class="truncate" data-orange-select-label>{{ $selectedRoleLabel }}</span>
                                <svg class="h-4 w-4 shrink-0 text-orange-500 transition-transform duration-150" data-orange-select-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div
                                role="listbox"
                                data-orange-select-menu
                                class="absolute left-0 right-0 z-30 mt-1.5 hidden overflow-hidden rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl"
                            >
                                @foreach ($roleOptions as $optVal => $optText)
                                    @php $isOptActive = $selectedRole === $optVal; @endphp
                                    <button
                                        type="button"
                                        role="option"
                                        data-orange-select-option="{{ $optVal }}"
                                        data-orange-select-text="{{ $optText }}"
                                        aria-selected="{{ $isOptActive ? 'true' : 'false' }}"
                                        class="{{ ! $loop->first ? 'mt-0.5 ' : '' }}flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition {{ $isOptActive ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700' }}"
                                    >
                                        <span>{{ $optText }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        @error('role')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- PASSWORD -->
                    <div class="mb-3">

                        <label for="password" class="block mb-2 text-xs font-semibold text-slate-600">
                            Password
                        </label>

                        <div class="relative">

                            <input id="password" type="password" name="password" required autocomplete="new-password"
                                placeholder="Create a password"
                                class="w-full rounded-xl border border-transparent
                                   bg-[#f3f6fa] px-4 py-3 pr-12 text-sm
                                   text-slate-800 outline-none transition
                                   placeholder:text-slate-400
                                   focus:border-blue-400 focus:bg-white
                                   focus:ring-4 focus:ring-blue-100
                                   @error('password') border-red-400 @enderror">

                            <button type="button" data-password-toggle="password" aria-label="Show password"
                                aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 hover:text-blue-500">

                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>

                            </button>

                        </div>

                        @error('password')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror

                    </div>


                    <!-- CONFIRM PASSWORD -->
                    <div class="mb-5">

                        <label for="password_confirmation" class="block mb-2 text-xs font-semibold text-slate-600">
                            Confirm Password
                        </label>

                        <div class="relative">

                            <input id="password_confirmation" type="password" name="password_confirmation" required
                                autocomplete="new-password" placeholder="Confirm your password"
                                class="w-full rounded-xl border border-transparent
                                   bg-[#f3f6fa] px-4 py-3 pr-12 text-sm
                                   text-slate-800 outline-none transition
                                   placeholder:text-slate-400
                                   focus:border-blue-400 focus:bg-white
                                   focus:ring-4 focus:ring-blue-100
                                   @error('password') border-red-400 @enderror">

                            <button type="button" data-password-toggle="password_confirmation"
                                aria-label="Show confirm password" aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 hover:text-blue-500">

                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>

                            </button>

                        </div>

                        @error('password')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror

                    </div>


                    <!-- CREATE ACCOUNT BUTTON -->
                    <button type="submit"
                        class="group flex w-full items-center justify-center gap-2
                           rounded-xl bg-[#258ee9] px-5 py-3.5
                           text-sm font-semibold text-white
                           shadow-sm shadow-blue-200 transition duration-200
                           hover:bg-blue-600 active:scale-[0.99]">

                        Create Account

                        <svg class="w-4 h-4 transition group-hover:translate-x-1" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                        </svg>

                    </button>

                </form>


                <!-- LOGIN LINK -->
                @if (Route::has('login'))
                    <p class="mt-5 text-xs text-center text-slate-400">

                        Already have an account?

                        <a href="{{ route('login') }}" data-page-transition
                            class="font-semibold text-blue-500 hover:text-blue-700">
                            Log in
                        </a>

                    </p>
                @endif

            </div>


            <!-- FOOTER -->
            <footer class="pt-3 mt-auto">

                <p class="text-center text-[11px] text-slate-400 lg:text-left">
                    © {{ date('Y') }} RestoMenu. All rights reserved.
                </p>

            </footer>

        </section>



        <!-- RIGHT: IMAGE SPACE -->
        <section class="relative hidden overflow-hidden bg-[#edf4f5] lg:block">
            <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1400&q=85"
                alt="Restaurant Interior" class="absolute inset-0 z-0 object-cover w-full h-full">
            <x-auth-visual />

        </section>


    </main>


    <!-- PAGE TRANSITION -->
    <x-auth-transition />


    <!-- PASSWORD VISIBILITY -->
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach(function(button) {

            button.addEventListener('click', function() {

                const inputId = this.dataset.passwordToggle;
                const passwordInput = document.getElementById(inputId);

                if (!passwordInput) return;

                const isHidden = passwordInput.type === 'password';

                passwordInput.type = isHidden ? 'text' : 'password';

                this.setAttribute(
                    'aria-label',
                    isHidden ? 'Hide password' : 'Show password'
                );

                this.setAttribute(
                    'aria-pressed',
                    isHidden ? 'true' : 'false'
                );

            });

        });

        // Custom orange-themed role dropdown
        (function () {
            const dropdowns = Array.from(document.querySelectorAll('[data-orange-select]'));
            const ACTIVE_CLS = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition bg-orange-500 text-white';
            const INACTIVE_CLS = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition text-stone-700 hover:bg-orange-50 hover:text-orange-700';

            const closeAll = (except = null) => {
                dropdowns.forEach((dd) => {
                    if (dd === except) return;
                    dd.querySelector('[data-orange-select-menu]')?.classList.add('hidden');
                    dd.querySelector('[data-orange-select-trigger]')?.setAttribute('aria-expanded', 'false');
                    dd.querySelector('[data-orange-select-chevron]')?.classList.remove('rotate-180');
                });
            };

            dropdowns.forEach((dd) => {
                const trigger = dd.querySelector('[data-orange-select-trigger]');
                const menu = dd.querySelector('[data-orange-select-menu]');
                const input = dd.querySelector('[data-orange-select-input]');
                const labelEl = dd.querySelector('[data-orange-select-label]');
                const chevron = dd.querySelector('[data-orange-select-chevron]');
                const options = Array.from(dd.querySelectorAll('[data-orange-select-option]'));

                trigger?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isOpen = !menu.classList.contains('hidden');
                    closeAll(dd);
                    menu.classList.toggle('hidden', isOpen);
                    trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                    chevron?.classList.toggle('rotate-180', !isOpen);
                });

                options.forEach((optBtn) => {
                    optBtn.addEventListener('click', () => {
                        const nextVal = optBtn.dataset.orangeSelectOption ?? '';
                        const nextText = optBtn.dataset.orangeSelectText || optBtn.textContent?.trim() || '';
                        if (input) input.value = nextVal;
                        if (labelEl) labelEl.textContent = nextText;
                        options.forEach((btn, idx) => {
                            const active = btn === optBtn;
                            btn.setAttribute('aria-selected', active ? 'true' : 'false');
                            btn.className = `${idx > 0 ? 'mt-0.5 ' : ''}${active ? ACTIVE_CLS : INACTIVE_CLS}`;
                        });
                        closeAll();
                    });
                });
            });

            document.addEventListener('click', () => closeAll());
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeAll();
            });
        })();
    </script>

</body>

</html>
