<x-app-layout>
    <x-slot name="header">Profile</x-slot>

    @php
        $user = auth()->user();
        $isCashier = $user->isCashier();

        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';
        $primary = 'inline-flex h-10 items-center justify-center px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-white transition';
    @endphp

    @if ($errors->any())
        <div class="mb-4 text-sm text-woku-red bg-red-50 dark:bg-red-500/10 rounded-lg px-4 py-2.5 border border-red-200 dark:border-red-500/20">
            {{ $errors->first() }}
        </div>
    @endif

    @if ($isCashier)

        {{-- ============================================================
             CASHIER VIEW — tile grid. Each tile is a compact square-ish
             panel; they fill the row edge-to-edge so the page has no
             dead horizontal space.
             ============================================================ --}}
        <div class="mx-auto max-w-5xl space-y-5">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">

                {{-- Signed in as --}}
                <div class="{{ $card }} p-5 flex flex-col justify-between min-h-[8.5rem]">
                    <p class="{{ $label }}">Signed in as</p>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-woku-red text-white flex items-center justify-center text-sm font-semibold shrink-0">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="font-medium truncate">{{ $user->name }}</p>
                            <p class="text-xs text-woku-muted truncate">
                                {{ $user->username }} &middot; {{ $user->displayRole() }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Name --}}
                <div class="{{ $card }} p-5 flex flex-col justify-between min-h-[8.5rem]">
                    <p class="{{ $label }}">Name</p>
                    <p class="text-lg font-semibold break-words">{{ $user->name }}</p>
                </div>

                {{-- Username --}}
                <div class="{{ $card }} p-5 flex flex-col justify-between min-h-[8.5rem]">
                    <p class="{{ $label }}">Username</p>
                    <p class="text-lg font-semibold break-all">{{ $user->username }}</p>
                </div>

                {{-- My shift date --}}
                <div class="{{ $card }} p-5 flex flex-col justify-between min-h-[8.5rem]">
                    <p class="{{ $label }}">My shift</p>
                    <div>
                        <p class="text-lg font-semibold">Today</p>
                        <p class="text-xs text-woku-muted mt-0.5">{{ now()->format('l, F j, Y') }}</p>
                    </div>
                </div>

                {{-- Orders --}}
                <div class="{{ $card }} p-5 flex flex-col justify-between min-h-[8.5rem]">
                    <p class="{{ $label }}">Orders</p>
                    <p class="text-2xl font-semibold tabular-nums">{{ number_format($myShift['orders']) }}</p>
                </div>

                {{-- Sales --}}
                <div class="{{ $card }} p-5 flex flex-col justify-between min-h-[8.5rem]">
                    <p class="{{ $label }}">Sales</p>
                    <p class="text-2xl font-semibold tabular-nums">₱{{ number_format($myShift['sales'], 2) }}</p>
                </div>
            </div>

            {{-- Password note, full-width, small --}}
            <div class="{{ $card }} p-5">
                <h2 class="font-semibold mb-1">Password</h2>
                <p class="text-sm text-woku-muted">
                    Ask an owner to reset your password if you need a new one.
                </p>
            </div>
        </div>

    @else

        {{-- ============================================================
             ADMIN VIEW — stacked cards. The editable forms want full-width
             rows; tiles would cramp them.
             ============================================================ --}}
        <div class="mx-auto max-w-2xl space-y-5">

            {{-- Account summary --}}
            <div class="{{ $card }} p-5">
                <p class="{{ $label }}">Signed in as</p>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-woku-red text-white flex items-center justify-center text-sm font-semibold">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <div>
                        <p class="font-medium">{{ $user->name }}</p>
                        <p class="text-xs text-woku-muted">
                            {{ $user->username }} &middot; {{ $user->displayRole() }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Editable profile --}}
            <div class="{{ $card }} p-5">
                <h2 class="font-semibold mb-1">Profile Information</h2>
                <p class="text-sm text-woku-muted mb-4">Update your display name and the username you use to log in.</p>

                <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="name" class="{{ $label }}">Name</label>
                        <input id="name" name="name" type="text" required autofocus autocomplete="name"
                               value="{{ old('name', $user->name) }}"
                               class="{{ $input }}">
                        @error('name')
                            <p class="mt-1 text-xs text-woku-red">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="username" class="{{ $label }}">Username</label>
                        <input id="username" name="username" type="text" required autocomplete="username"
                               autocapitalize="none" spellcheck="false"
                               value="{{ old('username', $user->username) }}"
                               class="{{ $input }}">
                        <p class="mt-1 text-xs text-woku-muted">You'll use this to log in next time. Letters, numbers, dashes, and underscores only.</p>
                        @error('username')
                            <p class="mt-1 text-xs text-woku-red">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" class="{{ $primary }}">Save</button>
                        @if (session('status') === 'profile-updated')
                            <p x-data="{ show: true }" x-show="show" x-transition
                               x-init="setTimeout(() => show = false, 2500)"
                               class="text-sm text-emerald-600">Saved.</p>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Change password --}}
            <div class="{{ $card }} p-5">
                <h2 class="font-semibold mb-1">Change Password</h2>
                <p class="text-sm text-woku-muted mb-4">Use a long, unique password. You will stay logged in after changing it.</p>

                <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="{{ $label }}">Current Password</label>
                        <input id="current_password" name="current_password" type="password" required
                               autocomplete="current-password" class="{{ $input }}">
                        @error('current_password', 'updatePassword')
                            <p class="mt-1 text-xs text-woku-red">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="{{ $label }}">New Password</label>
                        <input id="password" name="password" type="password" required
                               autocomplete="new-password" class="{{ $input }}">
                        @error('password', 'updatePassword')
                            <p class="mt-1 text-xs text-woku-red">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="{{ $label }}">Confirm New Password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required
                               autocomplete="new-password" class="{{ $input }}">
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" class="{{ $primary }}">Update Password</button>
                        @if (session('status') === 'password-updated')
                            <p x-data="{ show: true }" x-show="show" x-transition
                               x-init="setTimeout(() => show = false, 2500)"
                               class="text-sm text-emerald-600">Password updated.</p>
                        @endif
                    </div>
                </form>
            </div>
        </div>

    @endif
</x-app-layout>