<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="{ dark: localStorage.getItem('woku-theme') === 'dark' }" x-init="$watch('dark', v => localStorage.setItem('woku-theme', v ? 'dark' : 'light'))" :class="{ 'dark': dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'WokuPOS') }}</title>

    <script>
        // Apply the saved theme before first paint
        if (localStorage.getItem('woku-theme') === 'dark') document.documentElement.classList.add('dark');
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-woku-cream text-woku-ink dark:bg-woku-black dark:text-woku-cream">
    <div class="flex h-screen overflow-hidden">

        {{-- Sidebar --}}
        <aside class="hidden sm:flex sm:flex-col w-20 shrink-0 bg-woku-sand dark:bg-woku-black border-r border-black/5 dark:border-transparent items-center py-4 gap-1">
            <div class="mb-4 w-10 h-10 rounded-full overflow-hidden bg-woku-red flex items-center justify-center" title="Woku Asian Food">
            <img src="{{ asset('images/Woku_Logo.png') }}" alt="Woku Asian Food" class="w-full h-full object-cover">
        </div>

            @php
                // Role-aware sidebar. Cashiers get the counter flow (POS, Count, Receipts);
                // admins get the business panels (Home, Audit, Inventory, Users). Reports is
                // shared. Super admin never reaches this layout.
                $navItems = [
                    ['route' => 'dashboard', 'label' => 'Home', 'roles' => ['admin']],
                    ['route' => 'pos.index', 'label' => 'POS', 'roles' => ['cashier']],
                    ['route' => 'stock-count.create', 'label' => 'Count', 'roles' => ['cashier', 'admin'], 'match' => ['stock-count.*']],
                    ['route' => 'receipts.index', 'label' => 'Receipts', 'roles' => ['cashier']],
                    ['route' => 'audit.index', 'label' => 'Audit', 'roles' => ['admin']],
                    ['route' => 'inventory.index', 'label' => 'Inventory', 'roles' => ['admin'], 'match' => ['inventory.*', 'products.*']],
                    ['route' => 'reports.index', 'label' => 'Reports', 'roles' => ['cashier', 'admin']],
                    ['route' => 'users.index', 'label' => 'Users', 'roles' => ['admin']],
                ];
            @endphp

            @foreach ($navItems as $item)
                @continue(! in_array(auth()->user()->role, $item['roles'], true))
                @php
                    $patterns = $item['match'] ?? [$item['route']];
                    $patterns = is_array($patterns) ? $patterns : [$patterns];
                    $active = request()->routeIs(...$patterns);
                @endphp
                <a href="{{ route($item['route']) }}"
                   class="w-14 py-2.5 rounded-xl flex flex-col items-center gap-1 text-[11px] transition
                          {{ $active ? 'bg-woku-red text-woku-cream' : 'text-woku-ink/60 hover:text-woku-ink hover:bg-black/5 dark:text-woku-cream/60 dark:hover:text-woku-cream dark:hover:bg-white/5' }}">
                    <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        @if ($item['route'] === 'dashboard')
                            <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
                            <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                        @elseif ($item['route'] === 'audit.index')
                            <path d="M9 4h6a1 1 0 0 1 1 1v1H8V5a1 1 0 0 1 1-1z"/><path d="M8 6H6a1 1 0 0 0-1 1v13a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1h-2"/><path d="M9 12h6M9 16h4"/>
                        @elseif ($item['route'] === 'receipts.index')
                            <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6M9 12h6"/>
                        @elseif ($item['route'] === 'users.index')
                            <circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5 6.5-5s5.5 1.5 6.5 5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 15c2 .5 3.5 2 4 5"/>
                        @elseif ($item['route'] === 'reports.index')
                            <path d="M5 21V11M12 21V4M19 21v-7"/>
                        @elseif ($item['route'] === 'stock-count.create')
                            <path d="M9 3h6a1 1 0 0 1 1 1v1H8V4a1 1 0 0 1 1-1z"/>
                            <path d="M8 5H6a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1h-2"/>
                            <path d="M8.5 12.5l2 2 4.5-4.5"/>
                        @else
                            <path d="M6 3h12l1 5H5l1-5z"/><path d="M5 8v11a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8"/><path d="M10 12a2 2 0 0 0 4 0"/>
                        @endif
                    </svg>
                    {{ $item['label'] }}
                </a>
            @endforeach

            <div class="mt-auto flex flex-col items-center gap-2">
                <button @click="dark = !dark" class="w-10 h-10 rounded-full flex items-center justify-center text-woku-ink/70 hover:text-woku-ink hover:bg-black/5 dark:text-woku-cream/70 dark:hover:text-woku-cream dark:hover:bg-white/5" title="Toggle theme">
                    <svg x-show="!dark" viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4 12H2M22 12h-2M5 5l1.4 1.4M17.6 17.6 19 19M19 5l-1.4 1.4M6.4 17.6 5 19"/></svg>
                    <svg x-show="dark" viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8z"/></svg>
                </button>
                <a href="{{ route('profile.edit') }}" class="w-10 h-10 rounded-full flex items-center justify-center text-woku-ink/70 hover:text-woku-ink hover:bg-black/5 dark:text-woku-cream/70 dark:hover:text-woku-cream dark:hover:bg-white/5" title="Profile">
                    <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c1.5-3.5 4.5-5 7-5s5.5 1.5 7 5"/></svg>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-10 h-10 rounded-full flex items-center justify-center text-woku-ink/70 hover:text-woku-red hover:bg-black/5 dark:text-woku-cream/70 dark:hover:bg-white/5" title="Log out">
                        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main column --}}
        <div class="flex-1 flex flex-col min-w-0">

            {{-- Topbar --}}
            <header class="flex items-center justify-between px-6 py-4 border-b border-black/5 dark:border-white/5">
                <div>
                    <h1 class="text-lg font-semibold">{{ $header ?? 'Dashboard' }}</h1>
                    <p class="text-sm text-woku-muted">{{ now()->format('l, F j, Y') }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Online
                    </span>
                    <div class="flex items-center gap-2 pl-3 border-l border-black/25 dark:border-white/30">
                        <div class="w-8 h-8 rounded-full bg-woku-red text-woku-cream flex items-center justify-center text-sm font-semibold">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="leading-tight">
                            <p class="text-sm font-medium">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-woku-muted capitalize">{{ auth()->user()->displayRole() }}</p>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto p-6">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>