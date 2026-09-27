<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>System &mdash; {{ config('app.name', 'WokuPOS') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-woku-black min-h-screen flex items-center justify-center px-4">

    <div class="w-full max-w-lg">
        {{-- Card: white on a near-black page. --}}
        <div class="bg-woku-surface rounded-2xl border border-woku-border p-7">
            <h1 class="text-woku-ink font-semibold text-xl mb-1">System Account</h1>
            <p class="text-woku-muted text-sm mb-6">
                Signed in as <strong>{{ auth()->user()->username }}</strong>.
            </p>

            {{-- Inset note: recessed gray inside the white card. --}}
            <div class="text-sm text-woku-muted bg-woku-bg rounded-lg p-4 mb-6">
                This account is reserved for IT / vendor-level maintenance.
                It has no access to the POS, Dashboard, Inventory, or Reports.
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full bg-woku-red hover:bg-woku-red-dark text-white font-medium text-sm rounded-lg py-2.5 transition">
                    Log Out
                </button>
            </form>
        </div>
    </div>

</body>
</html>