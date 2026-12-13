<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in &mdash; {{ config('app.name', 'WokuPOS') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased min-h-screen bg-woku-band-dark">

    <div class="min-h-screen flex items-center justify-center px-6 py-12">

        <div class="w-full max-w-2xl">

            <div class="rounded-3xl shadow-2xl overflow-hidden
                        bg-white dark:bg-woku-surface-dark
                        border border-white/10
                        flex flex-col md:flex-row">

                <div class="md:w-2/5 flex flex-col items-center justify-center p-8 md:p-10 bg-woku-black">
                    {{-- Hot pot SVG --}}
                    <div class="w-24 h-24 sm:w-32 sm:h-32 flex items-center justify-center text-white mb-4">
                        <svg viewBox="0 0 48 48" class="w-full h-full" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Woku Asian Food">
                            <path d="M18 14c-2-2 2-4 0-7M24 14c-2-2 2-4 0-7M30 14c-2-2 2-4 0-7" stroke="#E1382D"/>
                            <path d="M9 20h30"/>
                            <path d="M12 20v9a10 10 0 0 0 10 10h4a10 10 0 0 0 10-10v-9"/>
                            <path d="M12 25H6M36 25h6"/>
                            <path d="M18 43h12"/>
                        </svg>
                    </div>
                    <p class="text-white font-semibold text-xl md:text-2xl text-center leading-tight">
                        Woku<br>Asian Food
                    </p>
                </div>

                <div class="md:w-3/5 p-8 md:p-10 flex flex-col justify-center">

                    <h1 class="text-woku-ink dark:text-white font-semibold text-2xl mb-1">Log in</h1>
                    <p class="text-woku-muted text-sm mb-6">Use the account given to you by an owner.</p>

                    @if (session('status'))
                        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-3 py-2">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="space-y-5" autocomplete="off"
                          x-data="{
                              showPassword: false,
                              left: {{ (int) $lockedFor }},
                              init() {
                                  if (this.left > 0) {
                                      const t = setInterval(() => {
                                          this.left--;
                                          if (this.left <= 0) clearInterval(t);
                                      }, 1000);
                                  }
                              },
                          }">
                        @csrf

                        <p x-show="left > 0" x-cloak class="text-sm text-woku-red bg-red-50 dark:bg-red-500/10 rounded-lg px-3 py-2">
                            Too many failed attempts. Try again in <span x-text="left"></span> seconds.
                        </p>

                        <div>
                            <label for="username" class="block text-sm font-medium text-woku-ink dark:text-white mb-1.5">Username</label>
                            <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus
                                   autocomplete="off" autocapitalize="none" spellcheck="false"
                                   class="w-full rounded-lg border-2 @error('username') border-woku-red @else border-black/20 dark:border-white/25 @enderror
                                          bg-white dark:bg-white/5
                                          text-woku-ink dark:text-white placeholder:text-woku-muted
                                          focus:border-woku-red focus:ring-woku-red text-sm px-3 py-2.5">
                            @error('username')
                                <p class="mt-1.5 text-xs text-woku-red">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-woku-ink dark:text-white mb-1.5">Password</label>
                            <div class="relative" style="position: relative;">
                                <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required
                                       autocomplete="new-password"
                                       class="w-full rounded-lg border-2 @error('password') border-woku-red @else border-black/20 dark:border-white/25 @enderror
                                              bg-white dark:bg-white/5
                                              text-woku-ink dark:text-white placeholder:text-woku-muted
                                              focus:border-woku-red focus:ring-woku-red text-sm px-3 py-2.5 pr-10">
                                <button type="button"
                                        @click="showPassword = !showPassword"
                                        style="position: absolute; top: 0; bottom: 0; right: 0; display: flex; align-items: center;"
                                        :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                        :title="showPassword ? 'Hide password' : 'Show password'"
                                        class="px-3 text-woku-muted hover:text-woku-ink dark:hover:text-white transition">
                                    <svg x-show="!showPassword" viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg x-show="showPassword" viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-10-8-10-8a17.3 17.3 0 0 1 5.06-5.94"/>
                                        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 10 8 10 8a17.3 17.3 0 0 1-2.16 3.19"/>
                                        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                                        <line x1="2" y1="2" x2="22" y2="22"/>
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-1.5 text-xs text-woku-red">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="pt-2">
                            <button type="submit" :disabled="left > 0"
                                    class="w-full bg-woku-red hover:bg-woku-red-dark text-white font-medium text-sm rounded-lg py-2.5 transition disabled:opacity-40 disabled:cursor-not-allowed">
                                <span x-text="left > 0 ? 'Locked (' + left + 's)' : 'Log In'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</body>
</html>