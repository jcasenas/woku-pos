<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in &mdash; {{ config('app.name', 'WokuPOS') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-woku-black min-h-screen flex items-center justify-center px-4">

    <div class="w-full max-w-sm">
        <div class="flex flex-col items-center mb-8">
            <div class="w-14 h-14 rounded-full bg-woku-red flex items-center justify-center mb-3">
                <svg viewBox="0 0 24 24" class="w-7 h-7 text-woku-cream" fill="currentColor">
                    <path d="M12 2c1.2 2 3 3.6 3 6a3 3 0 1 1-6 0c0-.9.3-1.6.7-2.3C8.9 6.7 8 8.2 8 10a4 4 0 0 0 8 0c0-3.6-2.4-5.9-4-8z"/>
                    <path d="M6 14a6 6 0 0 0 12 0H6z"/>
                </svg>
            </div>
            <p class="text-woku-cream font-semibold tracking-tight text-lg">WOKU <span class="text-woku-red">ASIAN FOOD</span></p>
            <p class="text-woku-cream/50 text-sm mt-0.5">Point of Sale</p>
        </div>

        <div class="bg-woku-cream rounded-2xl p-7">
            <h1 class="text-woku-ink font-semibold text-xl mb-1">Sign in</h1>
            <p class="text-woku-muted text-sm mb-6">Use the account given to you by an owner.</p>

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
                    <label for="email" class="block text-sm font-medium text-woku-ink mb-1">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           class="w-full rounded-lg border-black/10 focus:border-woku-red focus:ring-woku-red text-sm">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-woku-ink mb-1">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           class="w-full rounded-lg border-black/10 focus:border-woku-red focus:ring-woku-red text-sm">
                </div>

                <label class="flex items-center gap-2 text-sm text-woku-muted">
                    <input type="checkbox" name="remember" class="rounded border-black/20 text-woku-red focus:ring-woku-red">
                    Remember me
                </label>

                <button type="submit"
                        class="w-full bg-woku-red hover:bg-woku-red-dark text-woku-cream font-medium text-sm rounded-lg py-2.5 transition">
                    Sign in
                </button>

                <a href="{{ route('password.request') }}" class="block text-center text-sm text-woku-muted hover:text-woku-red">
                    Forgot your password?
                </a>
            </form>
        </div>
    </div>

</body>
</html>
