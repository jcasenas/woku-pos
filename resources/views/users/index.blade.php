<x-app-layout>
    <x-slot name="header">Users</x-slot>

    @php
        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark '
                . 'text-woku-ink dark:text-white text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-surface-dark dark:text-white';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';
        $modal = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/10 shadow-xl '
               . 'w-full max-w-md p-5 max-h-[90vh] overflow-y-auto';
        $primary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-white transition';

        $roleLabels = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'cashier' => 'Cashier'];
        
        // Tabs logic
        $tabs = [
            '' => 'Active Users', 
            'admin' => 'Admins', 
            'cashier' => 'Cashiers',
            'archived' => 'Archived'
        ];
        $activeTab = $archived ? 'archived' : ($role ?? '');

        $assignableRoles = auth()->user()->isLeadAdmin() ? ['admin', 'cashier'] : ['cashier'];

        $staffForJs = $staff->mapWithKeys(fn ($person) => [$person->user_id => [
            'id' => $person->user_id,
            'name' => $person->name,
            'username' => $person->username,
            'role' => $person->role,
            'role_label' => $roleLabels[$person->role] ?? $person->role,
            'position' => $person->position ?? '',
            'is_active' => (bool) $person->is_active,
            'can_manage' => auth()->user()->canManage($person),
        ]]);

        $defaultRole = $assignableRoles[0] ?? 'cashier';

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
        $statusUrl = route('users.status', ['user' => '__ID__']);
    @endphp

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
            {{ session('status') }}
        </div>
    @endif

    <div x-data="usersApp()">

        <div class="flex gap-6 border-b border-black/10 dark:border-white/10 mb-5 overflow-x-auto">
            @foreach ($tabs as $key => $tabLabel)
                @php
                    $params = ['q' => $search];
                    if ($key === 'archived') {
                        $params['archived'] = 1;
                    } elseif ($key !== '') {
                        $params['role'] = $key;
                    }
                @endphp
                <a href="{{ route('users.index', array_filter($params)) }}"
                   class="pb-2 -mb-px text-sm font-medium border-b-2 whitespace-nowrap {{ $activeTab === $key ? 'border-woku-red text-woku-red' : 'border-transparent text-woku-muted hover:text-woku-ink dark:hover:text-white' }}">
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div class="relative">
                <svg viewBox="0 0 24 24"
                     class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-woku-muted pointer-events-none"
                     fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>
                </svg>
                <input type="text" x-model="search" placeholder="Search name or username"
                       class="{{ $input }} pl-9" style="width: 18rem;">
            </div>

            @if (!$archived)
                <button type="button" @click="openAdd()" class="{{ $primary }}">+ Add User</button>
            @endif
        </div>

        <div class="{{ $card }} overflow-x-auto">
            <table class="w-full text-sm min-w-[720px]">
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
                    <template x-for="person in filteredUsers" :key="person.id">
                        <tr class="border-b border-black/5 dark:border-white/5 last:border-0"
                            :class="person.is_active ? '' : 'opacity-60 bg-black/5 dark:bg-white/5'">
                            <td class="px-4 py-3 font-medium">
                                <span x-html="renderNameWithBadges(person)"></span>
                            </td>
                            <td class="px-4 py-3 text-woku-muted" x-text="person.username"></td>
                            <td class="px-4 py-3" x-text="person.role_label"></td>
                            <td class="px-4 py-3 text-woku-muted" x-text="person.position || '—'"></td>
                            <td class="px-4 py-3">
                                <template x-if="person.is_active">
                                    <span class="woku-badge-ok">Active</span>
                                </template>
                                <template x-if="!person.is_active">
                                    <span class="woku-badge-neutral">Archived</span>
                                </template>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <template x-if="person.can_manage">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="openEdit(person.id)" class="woku-btn-neutral">Edit</button>
                                        <button type="button" @click="openReset(person.id)" class="woku-btn-neutral">Reset Password</button>
                                        
                                        <button type="button" @click="confirmToggle(person)"
                                                :class="person.is_active ? 'woku-btn-warn' : 'woku-btn-ok'"
                                                x-text="person.is_active ? 'Archive' : 'Restore'"></button>
                                    </div>
                                </template>
                                <template x-if="!person.can_manage">
                                    <span class="text-xs text-woku-muted">&mdash;</span>
                                </template>
                            </td>
                        </tr>
                    </template>

                    <template x-if="filteredUsers.length === 0">
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-woku-muted">
                                <span x-show="search === ''">No users found.</span>
                                <span x-show="search !== ''">No users match &ldquo;<span x-text="search"></span>&rdquo;.</span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <form method="POST" x-ref="statusForm" class="hidden">
            @csrf
            @method('PATCH')
        </form>

        {{-- Confirmation Modal --}}
        <div x-show="confirmModalOpen" x-cloak style="display: none;"
             class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
             @click.self="confirmModalOpen = false" @keydown.escape.window="confirmModalOpen = false">
            <div class="{{ $modal }} max-w-sm">
                <h3 class="font-semibold mb-2" x-text="confirmMessage.title"></h3>
                <p class="text-sm text-woku-muted mb-5" x-text="confirmMessage.body"></p>

                <div class="flex justify-end gap-2">
                    <button type="button" @click="confirmModalOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Cancel</button>
                    <button type="button" @click="executeToggle()"
                            class="px-4 py-2 rounded-lg text-sm font-medium text-white transition"
                            :class="confirmActionType === 'archive' ? 'bg-woku-red hover:bg-woku-red-dark' : 'bg-emerald-600 hover:bg-emerald-700'">
                        <span x-text="confirmMessage.actionLabel"></span>
                    </button>
                </div>
            </div>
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
                    <p class="mb-3 text-sm rounded-lg border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20 px-3 py-2">{{ $errors->first() }}</p>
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
                        <p class="text-xs text-woku-muted mt-1">Used to log in. Letters, numbers and . _ - only.</p>
                    </div>

                    <div>
                        <label class="{{ $label }}">Role</label>
                        <select name="role" x-model="form.role" class="{{ $select }}">
                            @foreach ($assignableRoles as $assignable)
                                <option value="{{ $assignable }}" class="{{ $option }}">{{ $roleLabels[$assignable] }}</option>
                            @endforeach
                        </select>
                        @unless (auth()->user()->isLeadAdmin())
                            <p class="text-xs text-woku-muted mt-1">Only the owner can create admin accounts.</p>
                        @endunless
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
                            <label class="{{ $label }}">Password</label>
                            <input type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $input }}">
                            <p class="text-xs text-woku-muted mt-1">At least 8 characters.</p>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="formOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">Save</button>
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
                    <p class="mb-3 text-sm rounded-lg border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20 px-3 py-2">{{ $errors->first() }}</p>
                @endif

                <div>
                    <label class="{{ $label }}">New password</label>
                    <input type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $input }}">
                    <p class="text-xs text-woku-muted mt-1">At least 8 characters. Tell them the new password in person.</p>
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="resetOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">Reset Password</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('usersApp', () => ({
                users: @json($staffForJs),
                search: @json($search ?? ''),
                formOpen: @json($showFormAgain),
                resetOpen: @json($showResetAgain),
                form: @json($formState),
                reset: @json($resetState),
                storeUrl: @json($storeUrl),
                updateUrl: @json($updateUrl),
                passwordUrl: @json($passwordUrl),
                statusUrl: @json($statusUrl),
                defaultRole: @json($defaultRole),

                // Custom confirmation modal state
                confirmModalOpen: false,
                confirmMessage: { title: '', body: '', actionLabel: '' },
                confirmActionType: 'archive',
                pendingActionId: null,

                get filteredUsers() {
                    const q = this.search.trim().toLowerCase();
                    const list = Object.values(this.users);
                    if (q === '') return list;
                    return list.filter(u =>
                        u.name.toLowerCase().includes(q) ||
                        u.username.toLowerCase().includes(q)
                    );
                },

                get formAction() {
                    return this.form.id ? this.updateUrl.replace('__ID__', this.form.id) : this.storeUrl;
                },
                get resetAction() {
                    return this.passwordUrl.replace('__ID__', this.reset.id);
                },

                renderNameWithBadges(person) {
                    const name = String(person.name ?? '').trim();
                    const words = name.split(/\s+/);
                    const lastWord = words.pop() ?? '';
                    const leadingWords = words.length ? words.join(' ') + ' ' : '';

                    let badges = '';

                    if (person.id === {{ auth()->id() }}) {
                        badges += '<span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-woku-bg dark:bg-white/10 text-woku-muted">You</span>';
                    }

                    const escapedLeading = this.escapeHtml(leadingWords);
                    const escapedLast = this.escapeHtml(lastWord);

                    return escapedLeading
                        + '<span class="whitespace-nowrap">'
                        + escapedLast
                        + badges
                        + '</span>';
                },

                escapeHtml(str) {
                    return String(str)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');
                },

                confirmToggle(person) {
                    this.pendingActionId = person.id;
                    this.confirmActionType = person.is_active ? 'archive' : 'restore';
                    
                    if (person.is_active) {
                        this.confirmMessage = {
                            title: 'Archive User?',
                            body: 'They will be signed out and can no longer log in. You can restore them from the Archived tab.',
                            actionLabel: 'Archive'
                        };
                    } else {
                        this.confirmMessage = {
                            title: 'Restore User?',
                            body: 'This person will be able to log in again.',
                            actionLabel: 'Restore'
                        };
                    }
                    
                    this.confirmModalOpen = true;
                },

                executeToggle() {
                    if (!this.pendingActionId) return;
                    
                    const form = this.$refs.statusForm;
                    form.action = this.statusUrl.replace('__ID__', this.pendingActionId);
                    form.submit();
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