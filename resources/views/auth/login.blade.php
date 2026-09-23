<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in &mdash; {{ config('app.name', 'WokuPOS') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased min-h-screen flex flex-col lg:flex-row">

    {{-- Brand panel (left on desktop, top on mobile) --}}
    <div class="flex-1 bg-woku-black flex items-center justify-center px-6 py-10 lg:py-0">
        <div class="flex flex-col items-center text-center">
            <img src="{{ asset('images/Woku_Logo.png') }}"
                 alt="Woku Asian Food"
                 class="w-32 h-32 lg:w-44 lg:h-44 object-contain">
        </div>
    </div>

    {{-- Login panel (right on desktop, bottom on mobile) --}}
    <div class="flex-1 bg-woku-cream dark:bg-woku-black flex items-center justify-center px-6 py-10 lg:py-0">
        <div class="w-full max-w-sm">
            <h1 class="text-woku-ink dark:text-woku-cream font-semibold text-2xl mb-1">Log in</h1>

            @if (session('status'))
                <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-3 py-2">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 text-sm text-woku-red bg-red-50 rounded-lg px-3 py-2">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="username" class="block text-sm font-medium text-woku-ink dark:text-woku-cream mb-1.5">Username</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus
                           autocomplete="username" autocapitalize="none" spellcheck="false"
                           class="w-full rounded-lg border border-black/15 dark:border-white/20 bg-white dark:bg-woku-black
                                  text-woku-ink dark:text-woku-cream placeholder:text-woku-muted
                                  focus:border-woku-red focus:ring-woku-red text-sm px-3 py-2.5">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-woku-ink dark:text-woku-cream mb-1.5">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           class="w-full rounded-lg border border-black/15 dark:border-white/20 bg-white dark:bg-woku-black
                                  text-woku-ink dark:text-woku-cream placeholder:text-woku-muted
                                  focus:border-woku-red focus:ring-woku-red text-sm px-3 py-2.5">
                </div>

                <button type="submit"
                        class="w-full bg-woku-red hover:bg-woku-red-dark text-woku-cream font-medium text-sm rounded-lg py-2.5 transition mt-2">
                    Log In
                </button>
            </form>
        </div>
    </div>

</body>
</html>