<?php if (isset($component)) { $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54 = $attributes; } ?>
<?php $component = App\View\Components\AppLayout::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\AppLayout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
     <?php $__env->slot('header', null, []); ?> Users <?php $__env->endSlot(); ?>

    <?php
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
        $link = 'text-xs text-woku-muted dark:text-white/70 hover:text-woku-red';

        $roleLabels = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'cashier' => 'Cashier'];
        $tabs = ['' => 'All', 'admin' => 'Admins', 'cashier' => 'Cashiers'];

        // Regular admins can only create cashiers. Lead admin (CEO) can create either.
        $assignableRoles = auth()->user()->isLeadAdmin()
            ? ['admin', 'cashier']
            : ['cashier'];

        // Precomputed for Alpine, keyed by user_id — every field the client-side
        // row needs must live here, since the table body is now rendered by Alpine.
        $staffForJs = $staff->mapWithKeys(fn ($person) => [$person->user_id => [
            'id' => $person->user_id,
            'name' => $person->name,
            'username' => $person->username,
            'role' => $person->role,
            'role_label' => $roleLabels[$person->role] ?? $person->role,
            'position' => $person->position ?? '',
            'is_active' => (bool) $person->is_active,
            'is_lead_admin' => $person->isLeadAdmin(),
            'can_manage' => auth()->user()->canManage($person),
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
        $statusUrl = route('users.status', ['user' => '__ID__']);
    ?>

    <?php if(session('status')): ?>
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
            <?php echo e(session('status')); ?>

        </div>
    <?php endif; ?>

    <div x-data="usersApp()">

        
        <div class="flex gap-6 border-b border-black/10 dark:border-white/10 mb-5">
            <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $tabLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('users.index', array_filter(['role' => $key, 'q' => $search]))); ?>"
                   class="pb-2 -mb-px text-sm font-medium border-b-2 <?php echo e(($role ?? '') === $key ? 'border-woku-red text-woku-red' : 'border-transparent text-woku-muted hover:text-woku-ink dark:hover:text-white'); ?>">
                    <?php echo e($tabLabel); ?>

                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div class="relative">
                <svg viewBox="0 0 24 24"
                     class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-woku-muted pointer-events-none"
                     fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>
                </svg>
                <input type="text" x-model="search" placeholder="Search name or username"
                       class="<?php echo e($input); ?> pl-9" style="width: 18rem;">
            </div>

            <button type="button" @click="openAdd()" class="<?php echo e($primary); ?>">+ Add User</button>
        </div>

        
        <div class="<?php echo e($card); ?> overflow-x-auto">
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
                    <template x-for="person in filteredUsers" :key="person.id">
                        <tr class="border-b border-black/5 dark:border-white/5 last:border-0"
                            :class="person.is_active ? '' : 'opacity-60'">
                            <td class="px-4 py-3 font-medium">
                                <span x-text="person.name"></span>
                                <template x-if="person.id === <?php echo e(auth()->id()); ?>">
                                    <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-woku-bg dark:bg-white/10 text-woku-muted">You</span>
                                </template>
                                <template x-if="person.is_lead_admin">
                                    <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-woku-red/10 text-woku-red">Owner</span>
                                </template>
                            </td>
                            <td class="px-4 py-3 text-woku-muted" x-text="person.username"></td>
                            <td class="px-4 py-3" x-text="person.role_label"></td>
                            <td class="px-4 py-3 text-woku-muted" x-text="person.position || '—'"></td>
                            <td class="px-4 py-3">
                                <template x-if="person.is_active">
                                    <span class="woku-badge-ok">Active</span>
                                </template>
                                <template x-if="!person.is_active">
                                    <span class="text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-woku-bg dark:bg-white/10 text-woku-muted">Inactive</span>
                                </template>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <template x-if="person.can_manage">
                                    <div>
                                        <button type="button" @click="openEdit(person.id)" class="<?php echo e($link); ?> mr-3">Edit</button>
                                        <button type="button" @click="openReset(person.id)" class="<?php echo e($link); ?> mr-3">Reset Password</button>
                                        <button type="button" @click="toggleStatus(person)" class="<?php echo e($link); ?>"
                                                x-text="person.is_active ? 'Deactivate' : 'Activate'"></button>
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
            <?php echo csrf_field(); ?>
            <?php echo method_field('PATCH'); ?>
        </form>

        
        <div x-show="formOpen" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @click.self="formOpen = false" @keydown.escape.window="formOpen = false">
            <form method="POST" :action="formAction" class="<?php echo e($modal); ?>" autocomplete="off">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="editing_id" :value="form.id ?? ''">
                <template x-if="form.id">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <h3 class="font-semibold mb-4" x-text="form.id ? 'Edit User' : 'Add User'"></h3>

                <?php if($errors->any() && $showFormAgain): ?>
                    <p class="mb-3 text-sm rounded-lg border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20 px-3 py-2"><?php echo e($errors->first()); ?></p>
                <?php endif; ?>

                <div class="space-y-3">
                    <div>
                        <label class="<?php echo e($label); ?>">Full name</label>
                        <input type="text" name="name" x-model="form.name" required maxlength="100" class="<?php echo e($input); ?>">
                    </div>

                    <div>
                        <label class="<?php echo e($label); ?>">Username</label>
                        <input type="text" name="username" x-model="form.username" required minlength="3" maxlength="50"
                               autocapitalize="none" autocomplete="off" spellcheck="false" class="<?php echo e($input); ?>">
                        <p class="text-xs text-woku-muted mt-1">Used to log in. Letters, numbers and . _ - only.</p>
                    </div>

                    <div>
                        <label class="<?php echo e($label); ?>">Role</label>
                        <select name="role" x-model="form.role" class="<?php echo e($select); ?>">
                            <?php $__currentLoopData = $assignableRoles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $assignable): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($assignable); ?>" class="<?php echo e($option); ?>"><?php echo e($roleLabels[$assignable]); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <?php if (! (auth()->user()->isLeadAdmin())): ?>
                            <p class="text-xs text-woku-muted mt-1">Only the owner can create admin accounts.</p>
                        <?php endif; ?>
                    </div>

                    <div x-show="form.role === 'admin'">
                        <label class="<?php echo e($label); ?>">Position</label>
                        <input type="text" name="position" x-model="form.position" maxlength="50" list="positions"
                               placeholder="e.g. Operations Manager" class="<?php echo e($input); ?>">
                        <datalist id="positions">
                            <option value="CEO"></option>
                            <option value="Marketing Manager"></option>
                            <option value="Operations Manager"></option>
                        </datalist>
                    </div>

                    <template x-if="!form.id">
                        <div>
                            <label class="<?php echo e($label); ?>">Password</label>
                            <input type="password" name="password" required minlength="8" autocomplete="new-password" class="<?php echo e($input); ?>">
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

        
        <div x-show="resetOpen" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @click.self="resetOpen = false" @keydown.escape.window="resetOpen = false">
            <form method="POST" :action="resetAction" class="<?php echo e($modal); ?>" autocomplete="off">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>
                <input type="hidden" name="reset_id" :value="reset.id ?? ''">

                <h3 class="font-semibold mb-1">Reset Password</h3>
                <p class="text-sm text-woku-muted mb-4">Set a new password for <span class="font-medium" x-text="reset.name"></span>.</p>

                <?php if($errors->any() && $showResetAgain): ?>
                    <p class="mb-3 text-sm rounded-lg border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20 px-3 py-2"><?php echo e($errors->first()); ?></p>
                <?php endif; ?>

                <div>
                    <label class="<?php echo e($label); ?>">New password</label>
                    <input type="password" name="password" required minlength="8" autocomplete="new-password" class="<?php echo e($input); ?>">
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
                users: <?php echo json_encode($staffForJs, 15, 512) ?>,
                search: <?php echo json_encode($search ?? '', 15, 512) ?>,
                formOpen: <?php echo json_encode($showFormAgain, 15, 512) ?>,
                resetOpen: <?php echo json_encode($showResetAgain, 15, 512) ?>,
                form: <?php echo json_encode($formState, 15, 512) ?>,
                reset: <?php echo json_encode($resetState, 15, 512) ?>,
                storeUrl: <?php echo json_encode($storeUrl, 15, 512) ?>,
                updateUrl: <?php echo json_encode($updateUrl, 15, 512) ?>,
                passwordUrl: <?php echo json_encode($passwordUrl, 15, 512) ?>,
                statusUrl: <?php echo json_encode($statusUrl, 15, 512) ?>,
                defaultRole: <?php echo json_encode($defaultRole, 15, 512) ?>,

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

                toggleStatus(person) {
                    const message = person.is_active
                        ? 'Deactivate this account? They will be signed out and can no longer log in.'
                        : 'Let this person log in again?';
                    if (!confirm(message)) return;

                    const form = this.$refs.statusForm;
                    form.action = this.statusUrl.replace('__ID__', person.id);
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
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\Users\Admin\wokupos\resources\views/users/index.blade.php ENDPATH**/ ?>