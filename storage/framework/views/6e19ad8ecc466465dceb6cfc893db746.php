
<?php
    $fmt = fn ($value, $type) => \App\Services\ReportService::formatValue($value, $type);
    $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';
?>


<div class="<?php echo e($card); ?> overflow-hidden mb-5">

    
    <div class="px-5 py-4 bg-woku-band dark:bg-woku-band-dark border-b border-woku-border dark:border-woku-border-dark">
        <h2 class="text-lg font-semibold"><?php echo e($report['title']); ?></h2>
        <p class="text-sm text-woku-ink/70 dark:text-white/70 mt-0.5"><?php echo e($report['subtitle']); ?></p>
    </div>

    
    <div class="p-5">
        <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide mb-3">Summary</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <?php $__currentLoopData = $report['summary']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $type]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="rounded-xl bg-woku-bg dark:bg-white/5 px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs font-semibold text-woku-ink/80 dark:text-white/70 uppercase tracking-wide min-w-0 truncate"><?php echo e($label); ?></p>
                        <p class="text-lg font-semibold tabular-nums text-right shrink-0"><?php echo e($fmt($value, $type)); ?></p>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</div>


<?php $__currentLoopData = $report['tables']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $table): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="<?php echo e($card); ?> overflow-hidden mb-5 last:mb-0">

        
        <div class="px-5 py-3 bg-woku-band dark:bg-woku-band-dark border-b border-woku-border dark:border-woku-border-dark">
            <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide"><?php echo e($table['title']); ?></p>
        </div>

        
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/10 dark:border-white/10">
                        <?php $__currentLoopData = $table['columns']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$colLabel, $colType]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <th class="px-5 py-2.5 font-medium <?php echo e($colType === 'text' ? '' : 'text-right'); ?>"><?php echo e($colLabel); ?></th>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $table['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="border-b border-black/5 dark:border-white/5 last:border-0 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition">
                            <?php $__currentLoopData = $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <td class="px-5 py-2.5 <?php echo e($table['columns'][$i][1] === 'text' ? '' : 'text-right'); ?>"><?php echo e($fmt($cell, $table['columns'][$i][1])); ?></td>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="<?php echo e(count($table['columns'])); ?>" class="px-5 py-6 text-center text-woku-muted">No data for this period.</td>
                        </tr>
                    <?php endif; ?>

                    <?php if(! empty($table['footer']) && count($table['rows']) > 0): ?>
                        <tr class="font-semibold bg-woku-bg/40 dark:bg-white/[0.04] border-t-2 border-black/15 dark:border-white/20">
                            <?php $__currentLoopData = $table['footer']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <td class="px-5 py-3 <?php echo e($table['columns'][$i][1] === 'text' ? '' : 'text-right'); ?>"><?php echo e($fmt($cell, $table['columns'][$i][1])); ?></td>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>


<?php if(! empty($report['notes'])): ?>
    <div class="<?php echo e($card); ?> p-5 mt-5">
        <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide mb-2">Notes</p>
        <ul class="text-xs text-woku-muted space-y-1">
            <?php $__currentLoopData = $report['notes']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $note): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li>&middot; <?php echo e($note); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
<?php endif; ?><?php /**PATH C:\Users\Christine\OneDrive\Desktop\WOKU\woku-pos\resources\views/reports/_report.blade.php ENDPATH**/ ?>