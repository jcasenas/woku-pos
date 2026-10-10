
<?php
    $localKey = 'woku-inv-panel-'.$key;
?>

<div x-data="{
        open: localStorage.getItem('<?php echo e($localKey); ?>') !== 'closed',
        toggle() {
            this.open = ! this.open;
            localStorage.setItem('<?php echo e($localKey); ?>', this.open ? 'open' : 'closed');
        },
     }"
     class="<?php echo e($card); ?> overflow-hidden">

    <button type="button" @click="toggle()"
            :aria-expanded="open"
            class="w-full flex items-center justify-between gap-3 px-4 py-3
                   hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition">
        <span class="text-xs font-medium text-woku-muted uppercase tracking-wide text-left min-w-0 truncate">
            <?php echo e($title); ?>

            <span class="ml-1 normal-case font-normal">(<?php echo e($items->count()); ?>)</span>
        </span>
        <svg viewBox="0 0 24 24"
             class="w-4 h-4 shrink-0 text-woku-muted transition-transform duration-200"
             :class="open ? 'rotate-180' : ''"
             fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="M6 9l6 6 6-6"/>
        </svg>
    </button>

    <div x-show="open" x-collapse class="border-t border-black/5 dark:border-white/5">
        <div class="divide-y divide-black/5 dark:divide-white/5">
            <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $ingredient = $t->ingredient;
                    $unit = $t->unit;
                    $name = $ingredient?->ingredient_name ?? '—';
                    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
                ?>

                <div class="px-4 py-2.5 text-sm">
                    
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="font-medium truncate min-w-0"><?php echo e($name); ?></span>
                        <span class="text-xs text-woku-muted whitespace-nowrap shrink-0">
                            <?php echo e($t->relativeTime()); ?>

                        </span>
                    </div>

                    
                    <div class="flex items-baseline justify-between gap-2 mt-0.5">
                        <span class="text-woku-muted tabular-nums truncate min-w-0">
                            <?php if($kind === 'restock'): ?>
                                +<?php echo e($fmt($t->quantity)); ?> <?php echo e($unit); ?>

                            <?php else: ?>
                                <?php
                                    $system = (float) ($t->stockCount?->system_est_quantity ?? 0);
                                    $counted = (float) ($t->stockCount?->counted_quantity ?? $t->quantity);
                                ?>
                                <?php echo e($fmt($system)); ?> &rarr; <?php echo e($fmt($counted)); ?> <?php echo e($unit); ?>

                            <?php endif; ?>
                        </span>
                        <span class="text-xs text-woku-muted truncate min-w-0 text-right">
                            <?php echo e($t->user?->name ?? '—'); ?>

                        </span>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="px-4 py-6 text-center text-woku-muted text-sm">Nothing yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div><?php /**PATH C:\Users\Admin\wokupos\resources\views/inventory/_panel.blade.php ENDPATH**/ ?>