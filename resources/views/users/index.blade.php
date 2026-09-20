<x-app-layout>
    <x-slot name="header">Users</x-slot>

    @php
        $input = 'w-full h-10 rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black/60 '
               . 'text-woku-ink dark:text-woku-cream placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black '
                . 'text-woku-ink dark:text-woku-cream text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-black dark:text-woku-cream';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5';
        $modal = 'bg-white dark:bg-woku-black rounded-2xl border border-black/5 dark:border-white/10 shadow-xl '
               . 'w-full max-w-md p-5 max-h-[90vh] overflow-y-auto';
        $pillOn = 'bg-woku-red text-woku-cream';
        $pillOff = 'bg-white dark:bg-woku-black/40 text-woku-muted border border-black/5 dark:border-white/5';
        $primary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-woku-cream transition';
        $link = 'text-xs text-woku-muted hover:text-woku-red';

        $roleLabels = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'cashier' => 'Cashier'];
        $tabs = ['' => 'All', 'admin' => 'Admins', 'cashier' => 'Cashiers'];

        // Precomputed because the JSON directive can't take an inline array literal
        $staffForJs = $staff->mapWithKeys(fn ($person) => [$person->id => [
            'id' => $person->id,
            'name' => $person->name,
            'username' => $person->username,
            'role' => $person->role,
            'position' => $person->position ?? '',
        ]]);

        $defaultRole = $assignableRoles[0] ?? 'cashier';

        // After a failed save, reopen the right modal with what was typed
        $showFormAgain = old('reset_id') === null && old('editing_id') !== null;
        $showResetAgain = old('reset_id') !== null;
        $formState = [
            'id' => old('editing_id') ?: null,
            'name' => old('name', ''),
            'username' => old('username', ''),
            'role' => old('role', $defaultRole),
            'position' => old('position', ''),
        ];
        $resetState = [
            'id' => old('reset_id') ?: null,
            'name' => $staffForJs[old('reset_id')]['name'] ?? '',
        ];
        $storeUrl = route('users.store');
        $updateUrl = route('users.update', ['user' => '__ID__']);
        $passwordUrl = route('users.password', ['user' => '__ID__']);
    @endphp

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
            {{ session('status') }}
        </div>
    @endif

    <div x-data="usersApp()">

        {{-- Filters --}}
        <div class="flex flex-wrap items-end justify-between gap-3 mb-5" style="align-items: flex-end;">
            <div class="flex gap-2 overflow-x-auto pb-1">
                @foreach ($tabs as $key => $tabLabel)
                    <a href="{{ route('users.index', array_filter(['role' => $key, 'q' => $search])) }}"
                       class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition {{ ($role ?? '') === $key ? $pillOn : $pillOff }}">
                        {{ $tabLabel }}
                    </a>
                @endforeach
            </div>

            <div class="flex items-end gap-3" style="align-items: flex-end;">
                <form method="GET" action="{{ route('users.index') }}" class="flex items-end gap-2" style="align-items: flex-end;">
                    @if ($role)
                        <input type="hidden" name="role" value="{{ $role }}">
                    @endif
                    <input type="text" name="q" value="{{ $search }}" placeholder="Search name or username" class="{{ $input }}" style="width: 14rem;">
                    <button type="submit"
                            class="inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium border border-black/10 dark:border-white/10 text-woku-muted hover:text-woku-red">Search</button>
                </form>
                <button type="button" @click="openAdd()" class="{{ $primary }}">+ Add User</button>
            </div>
        </div>

        {{-- Staff table --}}
        <div class="{{ $card }} overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                        <th class="px-4 py-3 font-medium">Name</th>
                        <th class="px-4 py-3 font-medium">Username</th>
                        <th class="px-4 py-3 font-medium">Role</th>
                        <th class="px-4 py-3 font-medium">Position</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($staff as $person)
                        <tr class="border-b border-black/5 dark:border-white/5 last:border-0 {{ $person->is_active ? '' : 'opacity-60' }}">
                            <td class="px-4 py-3 font-medium">
                                {{ $person->name }}
                                @if ($person->id === auth()->id())
                                    <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-woku-sand dark:bg-white/10 text-woku-muted">You</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-woku-muted">{{ $person->username }}</td>
                            <td class="px-4 py-3">{{ $roleLabels[$person->role] ?? $person->role }}</td>
                            <td class="px-4 py-3 text-woku-muted">{{ $person->position ?: '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($person->is_active)
                                    <span class="text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700">Active</span>
                                @else
                                    <span class="text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-woku-sand dark:bg-white/10 text-woku-muted">Inactive</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if ($manageable[$person->id])
                                    <button type="button" @click="openEdit({{ $person->id }})" class="{{ $link }} mr-3">Edit</button>
                                    <button type="button" @click="openReset({{ $person->id }})" class="{{ $link }} mr-3">Reset Password</button>
                                    <form method="POST" action="{{ route('users.status', $person) }}" class="inline"
                                          onsubmit="return confirm('{{ $person->is_active ? 'Deactivate this account? They will be signed out and can no longer log in.' : 'Let this person log in again?' }}')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="{{ $link }}">{{ $person->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                @else
                                    <span class="text-xs text-woku-muted">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-woku-muted">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Add / edit modal --}}
        <div x-show="formOpen" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @click.self="formOpen = false" @keydown.escape.window="formOpen = false">
            <form method="POST" :action="formAction" class="{{ $modal }}" autocomplete="off">
                @csrf
                <input type="hidden" name="editing_id" :value="form.id ?? ''">
                <template x-if="form.id">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <h3 class="font-semibold mb-4" x-text="form.id ? 'Edit User' : 'Add User'"></h3>

                @if ($errors->any() && $showFormAgain)
                    <p class="mb-3 text-sm text-woku-red bg-red-50 rounded-lg px-3 py-2">{{ $errors->first() }}</p>
                @endif

                <div class="space-y-3">
                    <div>
                        <label class="{{ $label }}">Full name</label>
                        <input type="text" name="name" x-model="form.name" required maxlength="100" class="{{ $input }}">
                    </div>

                    <div>
                        <label class="{{ $label }}">Username</label>
                        <input type="text" name="username" x-model="form.username" required minlength="3" maxlength="50"
                               autocapitalize="none" autocomplete="off" spellcheck="false" class="{{ $input }}">
                        <p class="text-xs text-woku-muted mt-1">Used to log in. Lowercase letters, numbers and . _ - only.</p>
                    </div>

                    <div>
                        <label class="{{ $label }}">Role</label>
                        <select name="role" x-model="form.role" class="{{ $select }}">
                            @foreach ($assignableRoles as $assignable)
                                <option value="{{ $assignable }}" class="{{ $option }}">{{ $roleLabels[$assignable] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="form.role === 'admin'">
                        <label class="{{ $label }}">Position</label>
                        <input type="text" name="position" x-model="form.position" maxlength="50" list="positions"
                               placeholder="e.g. Operations Manager" class="{{ $input }}">
                        <datalist id="positions">
                            <option value="CEO"></option>
                            <option value="Marketing Manager"></option>
                            <option value="Operations Manager"></option>
                        </datalist>
                    </div>

                    <template x-if="!form.id">
                        <div>
                            <label class="{{ $label }}">Temporary password</label>
                            <input type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $input }}">
                            <p class="text-xs text-woku-muted mt-1">At least 8 characters. They can change it later from their profile.</p>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="formOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/10 dark:border-white/10">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-woku-cream transition">Save</button>
                </div>
            </form>
        </div>

        {{-- Reset password modal --}}
        <div x-show="resetOpen" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @click.self="resetOpen = false" @keydown.escape.window="resetOpen = false">
            <form method="POST" :action="resetAction" class="{{ $modal }}" autocomplete="off">
                @csrf
                @method('PUT')
                <input type="hidden" name="reset_id" :value="reset.id ?? ''">

                <h3 class="font-semibold mb-1">Reset Password</h3>
                <p class="text-sm text-woku-muted mb-4">Set a new password for <span class="font-medium" x-text="reset.name"></span>.</p>

                @if ($errors->any() && $showResetAgain)
                    <p class="mb-3 text-sm text-woku-red bg-red-50 rounded-lg px-3 py-2">{{ $errors->first() }}</p>
                @endif

                <div>
                    <label class="{{ $label }}">New password</label>
                    <input type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $input }}">
                    <p class="text-xs text-woku-muted mt-1">At least 8 characters. Tell them the new password in person.</p>
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="resetOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/10 dark:border-white/10">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-woku-cream transition">Reset Password</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('usersApp', () => ({
                users: @json($staffForJs),
                formOpen: @json($showFormAgain),
                resetOpen: @json($showResetAgain),
                form: @json($formState),
                reset: @json($resetState),
                storeUrl: @json($storeUrl),
                updateUrl: @json($updateUrl),
                passwordUrl: @json($passwordUrl),
                defaultRole: @json($defaultRole),

                get formAction() {
                    return this.form.id ? this.updateUrl.replace('__ID__', this.form.id) : this.storeUrl;
                },
                get resetAction() {
                    return this.passwordUrl.replace('__ID__', this.reset.id);
                },

                openAdd() {
                    this.form = { id: null, name: '', username: '', role: this.defaultRole, position: '' };
                    this.formOpen = true;
                },
                openEdit(id) {
                    const u = this.users[id];
                    this.form = { id: u.id, name: u.name, username: u.username, role: u.role, position: u.position };
                    this.formOpen = true;
                },
                openReset(id) {
                    this.reset = { id: id, name: this.users[id].name };
                    this.resetOpen = true;
                },
            }));
        });
    </script>
</x-app-layout>
