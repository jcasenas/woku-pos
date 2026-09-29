
<div class="flex gap-6 border-b border-black/5 dark:border-white/10 mb-8">
    <?php $__currentLoopData = ['inventory.index' => 'Ingredients', 'products.index' => 'Products']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $routeName => $tabLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="<?php echo e(route($routeName)); ?>"
           class="pb-2 -mb-px text-sm font-medium border-b-2 <?php echo e(request()->routeIs($routeName) ? 'border-woku-red text-woku-red' : 'border-transparent text-woku-muted hover:text-woku-ink dark:hover:text-white'); ?>">
            <?php echo e($tabLabel); ?>

        </a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php /**PATH C:\Users\Christine\OneDrive\Desktop\WOKU\woku-pos\resources\views/inventory/_tabs.blade.php ENDPATH**/ ?>