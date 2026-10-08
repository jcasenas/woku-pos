<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="{ dark: localStorage.getItem('woku-theme') === 'dark' }" x-init="$watch('dark', v => localStorage.setItem('woku-theme', v ? 'dark' : 'light'))" :class="{ 'dark': dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'WokuPOS') }}</title>

    <script>
        if (localStorage.getItem('woku-theme') === 'dark') document.documentElement.classList.add('dark');
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-woku-bg text-woku-ink dark:bg-woku-bg-dark dark:text-white"
      x-data="{ logoutOpen: false }"
      @keydown.escape.window="logoutOpen = false">
    <div class="flex h-screen overflow-hidden">

        {{-- Sidebar: black chrome in both themes. Red is reserved for
             the active state and brand accents, never a large surface.
             Inactive icons sit at 80% white — 60% reads too faint
             against pure black next to a bright content area.

             Nav order is by day-to-day importance:
               Home → POS → Inventory → Stock Count → Reports → Audit → Users
             Receipts is cashier-only and sits last, below the fold on
             purpose — a cashier reaches it from the post-sale receipt
             screen far more often than from here. --}}
        <aside class="hidden sm:flex sm:flex-col w-20 shrink-0 bg-woku-black border-r border-woku-border dark:border-woku-border-dark items-center py-4 gap-1">
            {{-- Logo: no container color. It sits directly on the black
                 sidebar, so a red circle behind it would only show as a rim. --}}
            <div class="mb-4 w-14 h-14 flex items-center justify-center" title="Woku Asian Food">
                <img src="{{ asset('images/Woku_Logo.png') }}" alt="Woku Asian Food" class="w-full h-full object-contain">
            </div>

            @php
                $navItems = [
                    ['route' => 'dashboard',          'label' => 'Home',        'roles' => ['admin']],
                    ['route' => 'pos.index',          'label' => 'POS',         'roles' => ['cashier', 'admin']],
                    ['route' => 'inventory.index',    'label' => 'Inventory',   'roles' => ['admin'], 'match' => ['inventory.*', 'products.*']],
                   // ['route' => 'stock-count.create', 'label' => 'Stock Count', 'roles' => ['cashier', 'admin'], 'match' => ['stock-count.*']],
                    ['route' => 'reports.index',      'label' => 'Reports',     'roles' => ['cashier', 'admin']],
                    ['route' => 'audit.index',        'label' => 'Audit',       'roles' => ['admin']],
                    ['route' => 'users.index',        'label' => 'Users',       'roles' => ['admin']],
                    ['route' => 'receipts.index',     'label' => 'Receipts',    'roles' => ['cashier']],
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
                   class="w-14 py-2.5 rounded-xl flex flex-col items-center gap-1 text-[10px] font-medium text-center leading-tight px-1 transition
                          {{ $active ? 'bg-woku-red text-white' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                    <svg viewBox="0 0 24 24" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        @if ($item['route'] === 'dashboard')
                            <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
                            <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                        @elseif ($item['route'] === 'pos.index')
                            {{-- Shopping cart — the counter. --}}
                            <path d="M3 3h2l2.4 12.3a1 1 0 0 0 1 .8h9.7a1 1 0 0 0 1-.8L21 7H6"/>
                            <circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>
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
                <button @click="dark = !dark" class="w-10 h-10 rounded-full flex items-center justify-center text-white/80 hover:text-white hover:bg-white/10" title="Toggle theme">
                    <svg x-show="!dark" viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4 12H2M22 12h-2M5 5l1.4 1.4M17.6 17.6 19 19M19 5l-1.4 1.4M6.4 17.6 5 19"/></svg>
                    <svg x-show="dark" viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8z"/></svg>
                </button>

                {{-- Help — replaces the previous Profile icon. The
                     header avatar above still links to Profile. --}}
                <a href="{{ route('help.index') }}"
                   class="w-10 h-10 rounded-full flex items-center justify-center text-white/80 hover:text-white hover:bg-white/10"
                   title="Help / User Manual">
                    <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M9.5 9a2.5 2.5 0 0 1 5 0c0 1.5-2.5 2-2.5 3.5"/>
                        <path d="M12 17h.01"/>
                    </svg>
                </a>

                <button type="button" @click="logoutOpen = true"
                        class="w-10 h-10 rounded-full flex items-center justify-center text-white/80 hover:text-woku-red hover:bg-white/10"
                        title="Log out">
                    <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                </button>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="flex items-center justify-between px-6 py-4 border-b border-woku-border dark:border-woku-border-dark bg-woku-bg dark:bg-woku-bg-dark">
                <div>
                    <h1 class="text-lg font-semibold">{{ $header ?? 'Dashboard' }}</h1>
                    <p class="text-sm text-woku-muted">{{ now()->format('l, F j, Y') }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('profile.edit') }}"
                       title="View profile"
                       class="flex items-center gap-2 pl-3 border-l border-woku-border dark:border-woku-border-dark">
                        <div class="w-8 h-8 rounded-full bg-woku-red text-white flex items-center justify-center text-sm font-semibold">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="leading-tight">
                            <p class="text-sm font-medium">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-woku-muted">{{ auth()->user()->displayRole() }}</p>
                        </div>
                    </a>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto px-6 pb-6 bg-woku-bg dark:bg-woku-bg-dark">
                {{ $slot }}
            </main>
        </div>

        {{-- Logout confirmation modal. Non-dismissable by backdrop click —
             an accidental click shouldn't cancel a deliberate logout. Escape
             closes it as an out. --}}
        <div x-show="logoutOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @keydown.escape.window="logoutOpen = false">
            <div class="bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/10 shadow-xl w-full max-w-sm p-5">
                <h3 class="font-semibold mb-1">Log out?</h3>
                <p class="text-sm text-woku-muted mb-5">
                    You'll need to sign in again to continue.
                </p>

                <div class="flex justify-end gap-2">
                    <button type="button" @click="logoutOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">
                        Cancel
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">
                            Log Out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>