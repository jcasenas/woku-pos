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
      x-data="{
          logoutOpen: false,
          navOpen: false,
          touchStartX: 0,
          touchStartY: 0,
          touchDeltaX: 0,

          startSwipe(e) {
              if (window.innerWidth >= 640) return;
              const t = e.touches[0];
              this.touchStartX = t.clientX;
              this.touchStartY = t.clientY;
              this.touchDeltaX = 0;
          },

          moveSwipe(e) {
              if (window.innerWidth >= 640) return;
              if (this.touchStartX === 0) return;
              const t = e.touches[0];
              this.touchDeltaX = t.clientX - this.touchStartX;
          },

          endSwipe(e) {
              if (window.innerWidth >= 640) return;
              if (this.touchStartX === 0) return;

              const deltaY = Math.abs((e.changedTouches[0]?.clientY ?? this.touchStartY) - this.touchStartY);
              if (this.touchDeltaX > 60 && deltaY < 40) {
                  this.navOpen = false;
              }

              this.touchStartX = 0;
              this.touchStartY = 0;
              this.touchDeltaX = 0;
          },
      }"
      @keydown.escape.window="logoutOpen = false; navOpen = false">
    <div class="flex h-screen overflow-hidden">

        <div x-show="navOpen" x-cloak x-transition.opacity
             @click="navOpen = false"
             class="fixed inset-0 z-30 bg-black/50 sm:hidden"
             aria-hidden="true"></div>

        <aside :class="navOpen ? 'translate-x-0' : '-translate-x-full'"
               :style="navOpen && touchDeltaX > 0 ? 'transform: translateX(' + Math.min(touchDeltaX, 60) + 'px);' : ''"
               @touchstart.passive="startSwipe($event)"
               @touchmove.passive="moveSwipe($event)"
               @touchend.passive="endSwipe($event)"
               class="fixed inset-y-0 left-0 z-40 flex flex-col w-64 shrink-0
                      -translate-x-full
                      bg-woku-black border-r border-woku-border dark:border-woku-border-dark
                      items-center py-4 gap-1
                      transition-transform duration-200 ease-out
                      sm:static sm:w-20 sm:translate-x-0 sm:transition-none sm:z-auto">

            {{-- Hot pot icon: inline SVG, no image request. --}}
            <div class="mb-4 w-14 h-14 flex items-center justify-center text-white" title="Woku Asian Food">
                <svg viewBox="0 0 48 48" class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Woku Asian Food">
                    <path d="M18 14c-2-2 2-4 0-7M24 14c-2-2 2-4 0-7M30 14c-2-2 2-4 0-7" stroke="#E1382D"/>
                    <path d="M9 20h30"/>
                    <path d="M12 20v9a10 10 0 0 0 10 10h4a10 10 0 0 0 10-10v-9"/>
                    <path d="M12 25H6M36 25h6"/>
                    <path d="M18 43h12"/>
                </svg>
            </div>

            @php
                $role = auth()->user()->role;

                // Super admin gets its own dedicated nav — System, Users,
                // Backups. It never reaches business panels (POS, inventory,
                // reports). The vendor uses this account for maintenance and
                // for creating the business's own admin accounts.
                if ($role === 'super_admin') {
                    $navItems = [
                        ['route' => 'system.index',  'label' => 'System',  'roles' => ['super_admin']],
                        ['route' => 'users.index',   'label' => 'Users',   'roles' => ['super_admin']],
                        ['route' => 'backups.index', 'label' => 'Backups', 'roles' => ['super_admin']],
                    ];
                } else {
                    $navItems = [
                        ['route' => 'dashboard',          'label' => 'Home',        'roles' => ['admin']],
                        ['route' => 'pos.index',          'label' => 'POS',         'roles' => ['cashier', 'admin']],
                        ['route' => 'inventory.index',    'label' => 'Inventory',   'roles' => ['admin'], 'match' => ['inventory.*', 'products.*']],
                        ['route' => 'stock-count.create', 'label' => 'Stock Count', 'roles' => ['cashier', 'admin'], 'match' => ['stock-count.*']],
                        ['route' => 'receipts.index',     'label' => 'Receipts',    'roles' => ['cashier']],
                        ['route' => 'reports.index',      'label' => 'Reports',     'roles' => ['cashier', 'admin']],
                        ['route' => 'audit.index',        'label' => 'Audit',       'roles' => ['admin']],
                        ['route' => 'backups.index',      'label' => 'Backups',     'roles' => ['admin']],
                        ['route' => 'users.index',        'label' => 'Users',       'roles' => ['admin']],
                    ];
                }
            @endphp

            <nav class="w-full flex-1 flex flex-col items-center gap-1 overflow-y-auto px-2 sm:px-0">
                @foreach ($navItems as $item)
                    @continue(! in_array($role, $item['roles'], true))
                    @php
                        $patterns = $item['match'] ?? [$item['route']];
                        $patterns = is_array($patterns) ? $patterns : [$patterns];
                        $active = request()->routeIs(...$patterns);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       @click="navOpen = false"
                       class="rounded-xl flex text-[10px] font-medium leading-tight transition
                              w-14 flex-col items-center text-center py-2.5 gap-1 px-1
                              max-sm:w-full max-sm:flex-row max-sm:items-center max-sm:justify-start
                              max-sm:gap-3 max-sm:py-3 max-sm:px-4 max-sm:text-sm max-sm:text-left
                              {{ $active ? 'bg-woku-red text-white' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                        <svg viewBox="0 0 24 24" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            @if ($item['route'] === 'dashboard')
                                <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
                                <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                            @elseif ($item['route'] === 'pos.index')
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
                            @elseif ($item['route'] === 'backups.index')
                                <path d="M21 12a9 9 0 0 1-9 9m9-9a9 9 0 0 0-9-9m9 9H3m9 9a9 9 0 0 1-9-9m9 9c1.5-2.3 2.5-5.3 2.5-9S13.5 5.3 12 3m0 18c-1.5-2.3-2.5-5.3-2.5-9S10.5 5.3 12 3m-9 9a9 9 0 0 1 9-9"/>
                            @elseif ($item['route'] === 'system.index')
                                <rect x="3" y="4" width="18" height="6" rx="1.5"/>
                                <rect x="3" y="14" width="18" height="6" rx="1.5"/>
                                <circle cx="7" cy="7" r="0.75" fill="currentColor" stroke="none"/>
                                <circle cx="7" cy="17" r="0.75" fill="currentColor" stroke="none"/>
                            @else
                                <path d="M6 3h12l1 5H5l1-5z"/><path d="M5 8v11a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8"/><path d="M10 12a2 2 0 0 0 4 0"/>
                            @endif
                        </svg>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="mt-auto flex flex-col items-center gap-2 w-full px-2 sm:px-0 pt-2 sm:pt-0 border-t border-white/10 sm:border-0">
                <a href="{{ route('help.index') }}"
                   @click="navOpen = false"
                   class="w-10 h-10 sm:w-10 sm:h-10 rounded-full flex items-center justify-center
                          text-white/80 hover:text-white hover:bg-white/10
                          max-sm:w-full max-sm:h-auto max-sm:flex-row max-sm:items-center max-sm:justify-start
                          max-sm:gap-3 max-sm:py-3 max-sm:px-4 max-sm:rounded-xl"
                   title="Help / User Manual">
                    <svg viewBox="0 0 24 24" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M9.5 9a2.5 2.5 0 0 1 5 0c0 1.5-2.5 2-2.5 3.5"/>
                        <path d="M12 17h.01"/>
                    </svg>
                    <span class="hidden max-sm:inline text-sm">Help</span>
                </a>

                <button type="button" @click="logoutOpen = true; navOpen = false"
                        class="w-10 h-10 sm:w-10 sm:h-10 rounded-full flex items-center justify-center
                               text-white/80 hover:text-woku-red hover:bg-white/10
                               max-sm:w-full max-sm:h-auto max-sm:flex-row max-sm:items-center max-sm:justify-start
                               max-sm:gap-3 max-sm:py-3 max-sm:px-4 max-sm:rounded-xl max-sm:text-woku-red"
                        title="Log out">
                    <svg viewBox="0 0 24 24" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                    <span class="hidden max-sm:inline text-sm">Log out</span>
                </button>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="flex items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-woku-border dark:border-woku-border-dark bg-woku-bg dark:bg-woku-bg-dark">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="navOpen = !navOpen"
                            class="sm:hidden shrink-0 w-9 h-9 flex items-center justify-center rounded-lg
                                   text-woku-ink dark:text-white
                                   border transition"
                            :class="navOpen
                                ? 'border-woku-red/40 text-woku-red bg-woku-red/5'
                                : 'border-black/15 dark:border-white/20 hover:border-woku-red/40 hover:text-woku-red'"
                            :aria-label="navOpen ? 'Close navigation' : 'Open navigation'"
                            :title="navOpen ? 'Close navigation' : 'Open navigation'">

                        <svg x-show="!navOpen" viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>

                        <svg x-show="navOpen" x-cloak viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <h1 class="text-lg font-semibold truncate">{{ $header ?? 'Dashboard' }}</h1>
                        <p class="text-sm text-woku-muted truncate">{{ now()->format('l, F j, Y') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <button type="button" @click="dark = !dark"
                            class="w-9 h-9 rounded-lg flex items-center justify-center
                                   text-woku-muted dark:text-white/70
                                   border border-black/15 dark:border-white/20
                                   hover:border-woku-red/40 hover:text-woku-red transition"
                            :title="dark ? 'Switch to light mode' : 'Switch to dark mode'">
                        <svg x-show="!dark" viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4 12H2M22 12h-2M5 5l1.4 1.4M17.6 17.6 19 19M19 5l-1.4 1.4M6.4 17.6 5 19"/></svg>
                        <svg x-show="dark" viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8z"/></svg>
                    </button>

                    @include('partials._notification-bell')

                    <a href="{{ route('profile.edit') }}"
                       title="View profile"
                       class="flex items-center gap-2 sm:pl-3 sm:border-l border-woku-border dark:border-woku-border-dark">
                        <div class="w-8 h-8 rounded-full bg-woku-red text-white flex items-center justify-center text-sm font-semibold shrink-0">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="hidden sm:block leading-tight">
                            <p class="text-sm font-medium">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-woku-muted">{{ auth()->user()->displayRole() }}</p>
                        </div>
                    </a>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto px-4 sm:px-6 pb-6 bg-woku-bg dark:bg-woku-bg-dark">
                {{ $slot }}
            </main>
        </div>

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