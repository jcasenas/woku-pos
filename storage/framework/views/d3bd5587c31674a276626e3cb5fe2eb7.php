<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Sign in &mdash; <?php echo e(config('app.name', 'WokuPOS')); ?></title>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="font-sans antialiased min-h-screen">

    <img src="<?php echo e(asset('images/Login_Bowl.jpg')); ?>"
         alt=""
         class="fixed inset-0 w-full h-full object-cover -z-20">

    
    <div class="fixed inset-0 bg-black/30 -z-10"></div>

    <div class="relative min-h-screen flex items-center justify-center px-6 py-12">

        <div class="w-full max-w-2xl">

            
            <div class="rounded-3xl shadow-2xl overflow-hidden
                        bg-white/85 dark:bg-woku-surface-dark/90 backdrop-blur-md
                        border border-white/20 dark:border-white/10
                        flex flex-col md:flex-row">

                <div class="md:w-2/5 flex items-center justify-center p-8 md:p-10"
                     style="background-color: #111111;">
                    <img src="<?php echo e(asset('images/Woku_Logo.png')); ?>"
                         alt="Woku Asian Food"
                         class="w-full h-full max-w-full max-h-full object-contain">
                </div>

                <div class="md:w-3/5 p-8 md:p-10 flex flex-col justify-center">

                    <h1 class="text-woku-ink dark:text-white font-semibold text-2xl mb-1">Log in</h1>
                    <p class="text-woku-muted text-sm mb-6">Use the account given to you by an owner.</p>

                    <?php if(session('status')): ?>
                        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-3 py-2">
                            <?php echo e(session('status')); ?>

                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?php echo e(route('login')); ?>" class="space-y-5" autocomplete="off" x-data="{ showPassword: false }">
                        <?php echo csrf_field(); ?>

                        <div>
                            <label for="username" class="block text-sm font-medium text-woku-ink dark:text-white mb-1.5">Username</label>
                            <input id="username" type="text" name="username" value="<?php echo e(old('username')); ?>" required autofocus
                                   autocomplete="off" autocapitalize="none" spellcheck="false"
                                   class="w-full rounded-lg border-2 <?php $__errorArgs = ['username'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-woku-red <?php else: ?> border-black/20 dark:border-white/25 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                          bg-white dark:bg-white/5
                                          text-woku-ink dark:text-white placeholder:text-woku-muted
                                          focus:border-woku-red focus:ring-woku-red text-sm px-3 py-2.5">
                            <?php $__errorArgs = ['username'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1.5 text-xs text-woku-red"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-woku-ink dark:text-white mb-1.5">Password</label>
                            <div class="relative" style="position: relative;">
                                <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required
                                       autocomplete="new-password"
                                       class="w-full rounded-lg border-2 <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-woku-red <?php else: ?> border-black/20 dark:border-white/25 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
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
                            <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="mt-1.5 text-xs text-woku-red"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div class="pt-2">
                            <button type="submit"
                                    class="w-full bg-woku-red hover:bg-woku-red-dark text-white font-medium text-sm rounded-lg py-2.5 transition">
                                Log In
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</body>
</html><?php /**PATH C:\Users\Christine\OneDrive\Desktop\WOKU\woku-pos\resources\views/auth/login.blade.php ENDPATH**/ ?>