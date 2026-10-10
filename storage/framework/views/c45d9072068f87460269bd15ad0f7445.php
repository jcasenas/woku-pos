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
     <?php $__env->slot('header', null, []); ?> Profile <?php $__env->endSlot(); ?>

    <?php
        $user = auth()->user();
        $isCashier = $user->isCashier();

        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';
        $primary = 'inline-flex h-10 items-center justify-center px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-white transition';
    ?>

    <?php if($errors->any()): ?>
        <div class="mb-4 text-sm text-woku-red bg-red-50 dark:bg-red-500/10 rounded-lg px-4 py-2.5 border border-red-200 dark:border-red-500/20">
            <?php echo e($errors->first()); ?>

        </div>
    <?php endif; ?>

    <?php if($isCashier): ?>

        
        <div class="mx-auto max-w-5xl space-y-5">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">

                
                <div class="<?php echo e($card); ?> p-5 flex flex-col justify-between min-h-[8.5rem]">
                    <p class="<?php echo e($label); ?>">Signed in as</p>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-woku-red text-white flex items-center justify-center text-sm font-semibold shrink-0">
                            <?php echo e(strtoupper(substr($user->name, 0, 1))); ?>

                        </div>
                        <div class="min-w-0">
                            <p class="font-medium truncate"><?php echo e($user->name); ?></p>
                            <p class="text-xs text-woku-muted truncate">
                                <?php echo e($user->username); ?> &middot; <?php echo e($user->displayRole()); ?>

                            </p>
                        </div>
                    </div>
                </div>

                
                <div class="<?php echo e($card); ?> p-5 flex flex-col justify-between min-h-[8.5rem]">
                    <p class="<?php echo e($label); ?>">Name</p>
                    <p class="text-lg font-semibold break-words"><?php echo e($user->name); ?></p>
                </div>

                
                <div class="<?php echo e($card); ?> p-5 flex flex-col justify-between min-h-[8.5rem]">
                    <p class="<?php echo e($label); ?>">Username</p>
                    <p class="text-lg font-semibold break-all"><?php echo e($user->username); ?></p>
                </div>

                
                <div class="<?php echo e($card); ?> p-5 flex flex-col justify-between min-h-[8.5rem]">
                    <p class="<?php echo e($label); ?>">My shift</p>
                    <div>
                        <p class="text-lg font-semibold">Today</p>
                        <p class="text-xs text-woku-muted mt-0.5"><?php echo e(now()->format('l, F j, Y')); ?></p>
                    </div>
                </div>

                
                <div class="<?php echo e($card); ?> p-5 flex flex-col justify-between min-h-[8.5rem]">
                    <p class="<?php echo e($label); ?>">Orders</p>
                    <p class="text-2xl font-semibold tabular-nums"><?php echo e(number_format($myShift['orders'])); ?></p>
                </div>

                
                <div class="<?php echo e($card); ?> p-5 flex flex-col justify-between min-h-[8.5rem]">
                    <p class="<?php echo e($label); ?>">Sales</p>
                    <p class="text-2xl font-semibold tabular-nums">₱<?php echo e(number_format($myShift['sales'], 2)); ?></p>
                </div>
            </div>

            
            <div class="<?php echo e($card); ?> p-5">
                <h2 class="font-semibold mb-1">Password</h2>
                <p class="text-sm text-woku-muted">
                    Ask an owner to reset your password if you need a new one.
                </p>
            </div>
        </div>

    <?php else: ?>

        
        <div class="mx-auto max-w-2xl space-y-5">

            
            <div class="<?php echo e($card); ?> p-5">
                <p class="<?php echo e($label); ?>">Signed in as</p>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-woku-red text-white flex items-center justify-center text-sm font-semibold">
                        <?php echo e(strtoupper(substr($user->name, 0, 1))); ?>

                    </div>
                    <div>
                        <p class="font-medium"><?php echo e($user->name); ?></p>
                        <p class="text-xs text-woku-muted">
                            <?php echo e($user->username); ?> &middot; <?php echo e($user->displayRole()); ?>

                        </p>
                    </div>
                </div>
            </div>

            
            <div class="<?php echo e($card); ?> p-5">
                <h2 class="font-semibold mb-1">Profile Information</h2>
                <p class="text-sm text-woku-muted mb-4">Update your display name and the username you use to log in.</p>

                <form method="POST" action="<?php echo e(route('profile.update')); ?>" class="space-y-4">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PATCH'); ?>

                    <div>
                        <label for="name" class="<?php echo e($label); ?>">Name</label>
                        <input id="name" name="name" type="text" required autofocus autocomplete="name"
                               value="<?php echo e(old('name', $user->name)); ?>"
                               class="<?php echo e($input); ?>">
                        <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <p class="mt-1 text-xs text-woku-red"><?php echo e($message); ?></p>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <div>
                        <label for="username" class="<?php echo e($label); ?>">Username</label>
                        <input id="username" name="username" type="text" required autocomplete="username"
                               autocapitalize="none" spellcheck="false"
                               value="<?php echo e(old('username', $user->username)); ?>"
                               class="<?php echo e($input); ?>">
                        <p class="mt-1 text-xs text-woku-muted">You'll use this to log in next time. Letters, numbers, dashes, and underscores only.</p>
                        <?php $__errorArgs = ['username'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <p class="mt-1 text-xs text-woku-red"><?php echo e($message); ?></p>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" class="<?php echo e($primary); ?>">Save</button>
                        <?php if(session('status') === 'profile-updated'): ?>
                            <p x-data="{ show: true }" x-show="show" x-transition
                               x-init="setTimeout(() => show = false, 2500)"
                               class="text-sm text-emerald-600">Saved.</p>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            
            <div class="<?php echo e($card); ?> p-5">
                <h2 class="font-semibold mb-1">Change Password</h2>
                <p class="text-sm text-woku-muted mb-4">Use a long, unique password. You will stay logged in after changing it.</p>

                <form method="POST" action="<?php echo e(route('password.update')); ?>" class="space-y-4">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PUT'); ?>

                    <div>
                        <label for="current_password" class="<?php echo e($label); ?>">Current Password</label>
                        <input id="current_password" name="current_password" type="password" required
                               autocomplete="current-password" class="<?php echo e($input); ?>">
                        <?php $__errorArgs = ['current_password', 'updatePassword'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <p class="mt-1 text-xs text-woku-red"><?php echo e($message); ?></p>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <div>
                        <label for="password" class="<?php echo e($label); ?>">New Password</label>
                        <input id="password" name="password" type="password" required
                               autocomplete="new-password" class="<?php echo e($input); ?>">
                        <?php $__errorArgs = ['password', 'updatePassword'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <p class="mt-1 text-xs text-woku-red"><?php echo e($message); ?></p>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <div>
                        <label for="password_confirmation" class="<?php echo e($label); ?>">Confirm New Password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required
                               autocomplete="new-password" class="<?php echo e($input); ?>">
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" class="<?php echo e($primary); ?>">Update Password</button>
                        <?php if(session('status') === 'password-updated'): ?>
                            <p x-data="{ show: true }" x-show="show" x-transition
                               x-init="setTimeout(() => show = false, 2500)"
                               class="text-sm text-emerald-600">Password updated.</p>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

    <?php endif; ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\Users\Admin\wokupos\resources\views/profile/edit.blade.php ENDPATH**/ ?>