
<?php
    $fmt = fn ($value, $type) => \App\Services\ReportService::formatValue($value, $type);

    // Card outline: slightly darker border in light mode so bands read
    // as distinct panels even when their fills are close in value.
    // Dark mode keeps the softer border since luminance already
    // separates the regions there.
    $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/[0.08] dark:border-white/5';
?>


<div class="<?php echo e($card); ?> overflow-hidden mb-5">

    
    <div class="px-4 sm:px-5 py-4 bg-woku-band dark:bg-woku-band-dark border-b border-black/[0.08] dark:border-woku-border-dark">
        <h2 class="text-lg font-semibold text-woku-ink dark:text-white"><?php echo e($report['title']); ?></h2>
        <p class="text-sm text-woku-ink/70 dark:text-white/70 mt-0.5"><?php echo e($report['subtitle']); ?></p>
    </div>

    
    <div class="p-4 sm:p-5">
        <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide mb-3">Summary</p>
        <div class="grid gap-3" style="grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr));">
            <?php $__currentLoopData = $report['summary']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $type]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="rounded-xl bg-woku-bg dark:bg-white/5 border border-black/[0.06] dark:border-transparent px-3 sm:px-4 py-3">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between sm:gap-3">
                        <p class="text-xs font-semibold text-woku-ink/80 dark:text-white/70 uppercase tracking-wide min-w-0 break-words"><?php echo e($label); ?></p>
                        <p class="text-lg font-semibold tabular-nums sm:text-right shrink-0"><?php echo e($fmt($value, $type)); ?></p>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</div>


<?php $__currentLoopData = $report['tables']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $table): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="<?php echo e($card); ?> overflow-hidden mb-5 last:mb-0">

        
        <div class="px-4 sm:px-5 py-3 bg-woku-band dark:bg-woku-band-dark border-b border-black/[0.08] dark:border-woku-border-dark">
            <p class="text-xs font-semibold text-woku-ink dark:text-white uppercase tracking-wide"><?php echo e($table['title']); ?></p>
        </div>

        
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/10 dark:border-white/10">
                        <?php $__currentLoopData = $table['columns']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$colLabel, $colType]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <th class="px-3 sm:px-5 py-2.5 font-medium whitespace-nowrap <?php echo e(in_array($colType, ['text', 'menu']) ? '' : 'text-right'); ?>"><?php echo e($colLabel); ?></th>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $table['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            // A row is a heading if its first cell starts with
                            // the sentinel prefix. Headings render as a
                            // full-width banner across every column, used to
                            // visually split categories inside a single day's
                            // inventory table.
                            $isHeading = is_string($row[0] ?? null) && str_starts_with($row[0], '__heading__');
                        ?>

                        <?php if($isHeading): ?>
                            
                            <tr class="bg-woku-bg dark:bg-white/[0.04] border-y border-black/[0.06] dark:border-white/5">
                                <td colspan="<?php echo e(count($table['columns'])); ?>"
                                    class="px-3 sm:px-5 py-2 text-xs font-semibold text-woku-muted uppercase tracking-wide">
                                    <?php echo e(substr($row[0], strlen('__heading__'))); ?>

                                </td>
                            </tr>
                        <?php else: ?>
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition">
                                <?php $__currentLoopData = $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php $colType = $table['columns'][$i][1]; ?>
                                    <td class="px-3 sm:px-5 py-2.5 align-top <?php echo e(in_array($colType, ['text', 'menu']) ? '' : 'text-right whitespace-nowrap'); ?>">
                                        <?php if($colType === 'menu'): ?>
                                            
                                            <span class="font-medium"><?php echo e($cell['name'] ?? ''); ?></span>
                                            <?php if(! empty($cell['toppings'])): ?>
                                                <span class="text-xs text-woku-muted">
                                                    (with <?php echo e(count($cell['toppings']) === 1
                                                        ? $cell['toppings'][0]
                                                        : implode(', ', array_slice($cell['toppings'], 0, -1)).' and '.end($cell['toppings'])); ?>)
                                                </span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php echo e($fmt($cell, $colType)); ?>

                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="<?php echo e(count($table['columns'])); ?>" class="px-3 sm:px-5 py-6 text-center text-woku-muted">No data for this period.</td>
                        </tr>
                    <?php endif; ?>

                    <?php if(! empty($table['footer']) && count($table['rows']) > 0): ?>
                        <tr class="font-semibold bg-woku-bg/40 dark:bg-white/[0.04] border-t-2 border-black/15 dark:border-white/20">
                            <?php $__currentLoopData = $table['footer']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $colType = $table['columns'][$i][1]; ?>
                                <td class="px-3 sm:px-5 py-3 align-top <?php echo e(in_array($colType, ['text', 'menu']) ? '' : 'text-right whitespace-nowrap'); ?>">
                                    <?php if($colType === 'menu'): ?>
                                        <span class="font-medium"><?php echo e(is_array($cell) ? ($cell['name'] ?? '') : $cell); ?></span>
                                        <?php if(is_array($cell) && ! empty($cell['toppings'])): ?>
                                            <span class="text-xs text-woku-muted">
                                                (with <?php echo e(count($cell['toppings']) === 1
                                                    ? $cell['toppings'][0]
                                                    : implode(', ', array_slice($cell['toppings'], 0, -1)).' and '.end($cell['toppings'])); ?>)
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php echo e($fmt($cell, $colType)); ?>

                                    <?php endif; ?>
                                </td>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php /**PATH C:\Users\Admin\wokupos\resources\views/reports/_report.blade.php ENDPATH**/ ?>