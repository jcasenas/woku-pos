<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo e($report['title']); ?></title>
    <style>
        /* DejaVu Sans ships with Dompdf and has the peso sign; the default fonts do not */
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #201F1C; }
        h1 { font-size: 16px; margin: 0; }
        h2 { font-size: 13px; margin: 14px 0 2px; }
        h3 { font-size: 10px; margin: 14px 0 4px; text-transform: uppercase; color: #6B6963; }
        .muted { color: #6B6963; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; background: #F1F0EC; border-bottom: 1px solid #9A978F; padding: 4px 6px; font-size: 9px; text-transform: uppercase; }
        td { padding: 4px 6px; border-bottom: 1px solid #E5E3DD; }
        .r { text-align: right; }
        .total td { font-weight: bold; border-top: 1px solid #9A978F; }
        .summary td { border: none; padding: 3px 6px; }
        .summary .label { color: #6B6963; width: 22%; }
        .summary .value { font-weight: bold; width: 28%; }
        .footer { margin-top: 20px; padding-top: 8px; border-top: 1px solid #E5E3DD; }

        /* Menu cell — base name and parenthetical share the same face
           (DejaVu Sans). No font-weight overrides, no family changes:
           Dompdf doesn't ship a 600-weight DejaVu Sans, so font-weight
           600 triggers a fallback that visibly changes the glyphs.
           Distinction is muted grey and one point of size only. */
        .menu-detail { font-size: 9px; color: #6B6963; }
    </style>
</head>
<body>
    <h1>Woku Asian Food</h1>

    <h2><?php echo e($report['title']); ?></h2>
    <div class="muted"><?php echo e($report['subtitle']); ?></div>

    <h3>Summary</h3>
    <table class="summary">
        <?php $__currentLoopData = array_chunk($report['summary'], 2); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pair): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr>
                <?php $__currentLoopData = $pair; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $type]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <td class="label"><?php echo e($label); ?></td>
                    <td class="value"><?php echo e(\App\Services\ReportService::formatValue($value, $type)); ?></td>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php if(count($pair) === 1): ?>
                    <td></td><td></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </table>

    <?php $__currentLoopData = $report['tables']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $table): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <h3><?php echo e($table['title']); ?></h3>
        <table>
            <thead>
                <tr>
                    <?php $__currentLoopData = $table['columns']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$colLabel, $colType]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <th class="<?php echo e(in_array($colType, ['text', 'menu']) ? '' : 'r'); ?>"><?php echo e($colLabel); ?></th>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $table['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <?php $__currentLoopData = $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $colType = $table['columns'][$i][1]; ?>
                            <td class="<?php echo e(in_array($colType, ['text', 'menu']) ? '' : 'r'); ?>">
                                <?php if($colType === 'menu'): ?>
                                    <?php echo e($cell['name'] ?? ''); ?><?php if(! empty($cell['toppings'])): ?><span class="menu-detail"> (with <?php echo e(count($cell['toppings']) === 1
                                                ? $cell['toppings'][0]
                                                : implode(', ', array_slice($cell['toppings'], 0, -1)).' and '.end($cell['toppings'])); ?>)</span><?php endif; ?>
                                <?php else: ?>
                                    <?php echo e(\App\Services\ReportService::formatValue($cell, $colType)); ?>

                                <?php endif; ?>
                            </td>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="<?php echo e(count($table['columns'])); ?>" class="muted">No data for this period.</td>
                    </tr>
                <?php endif; ?>

                <?php if(! empty($table['footer']) && count($table['rows']) > 0): ?>
                    <tr class="total">
                        <?php $__currentLoopData = $table['footer']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $colType = $table['columns'][$i][1]; ?>
                            <td class="<?php echo e(in_array($colType, ['text', 'menu']) ? '' : 'r'); ?>">
                                <?php if($colType === 'menu'): ?>
                                    <?php echo e(is_array($cell) ? ($cell['name'] ?? '') : $cell); ?><?php if(is_array($cell) && ! empty($cell['toppings'])): ?><span class="menu-detail"> (with <?php echo e(count($cell['toppings']) === 1
                                                ? $cell['toppings'][0]
                                                : implode(', ', array_slice($cell['toppings'], 0, -1)).' and '.end($cell['toppings'])); ?>)</span><?php endif; ?>
                                <?php else: ?>
                                    <?php echo e(\App\Services\ReportService::formatValue($cell, $colType)); ?>

                                <?php endif; ?>
                            </td>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    
    <div class="footer">
        <div class="muted">Generated by <?php echo e($generatedBy); ?> on <?php echo e($generatedAt->format('M j, Y g:i A')); ?></div>
    </div>
</body>
</html><?php /**PATH C:\Users\Admin\wokupos\resources\views/reports/pdf.blade.php ENDPATH**/ ?>