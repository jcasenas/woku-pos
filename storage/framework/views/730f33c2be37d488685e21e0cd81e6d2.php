<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo e($report['title']); ?></title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #201F1C; margin: 0; padding: 24px 32px; }

        /* ----------------------------------------------------------
           Brand header: circular logo, wordmark, red rule.
           The logo is wrapped in a div with border-radius 50%.
           Dompdf's CSS rendering of border-radius on images is
           inconsistent across versions — if the logo still comes
           out square, swap the file for a pre-cropped circle and
           change the img src, then delete the wrapper's border-radius.
           ---------------------------------------------------------- */
        .brand { text-align: center; margin-bottom: 18px; }
        .brand-logo-wrap {
            display: inline-block;
            width: 90px;
            height: 90px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid #1F1F1F;
        }
        .brand-logo { width: 100%; height: 100%; }
        .brand-name {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 0.12em;
            color: #1F1F1F;
            margin-top: 10px;
        }
        .brand-rule {
            border: 0;
            border-top: 2px solid #E1382D;
            width: 40px;
            margin: 10px auto 0;
        }

        /* ----------------------------------------------------------
           Report title block.
           ---------------------------------------------------------- */
        .report-band {
            background: #1F1F1F;
            color: #FFFFFF;
            padding: 10px 12px;
            margin: 14px 0;
            border-bottom: 2px solid #E1382D;
        }
        .report-band .title { font-size: 14px; font-weight: bold; letter-spacing: 0.02em; }
        .report-band .subtitle { font-size: 9px; color: #C8C8C8; margin-top: 3px; }

        /* ----------------------------------------------------------
           Section / table headings.
           ---------------------------------------------------------- */
        h3 {
            font-size: 10px;
            margin: 18px 0 6px;
            text-transform: uppercase;
            color: #1F1F1C;
            background: #E8E8EC;
            padding: 5px 8px;
            font-weight: bold;
            letter-spacing: 0.06em;
        }

        /* ----------------------------------------------------------
           Tables.
           ---------------------------------------------------------- */
        table { width: 100%; border-collapse: collapse; }
        th {
            text-align: left;
            background: transparent;
            color: #6B6963;
            border-bottom: 1px solid #9A978F;
            padding: 5px 6px;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        td { padding: 4px 6px; border-bottom: 1px solid #E5E3DD; }
        .r { text-align: right; }
        .total td { font-weight: bold; border-top: 2px solid #1F1F1F; }

        /* ----------------------------------------------------------
           Summary block.
           ---------------------------------------------------------- */
        .summary td { border: none; padding: 4px 6px; }
        .summary .label { color: #6B6963; width: 22%; text-transform: uppercase; font-size: 9px; letter-spacing: 0.04em; }
        .summary .value { font-weight: bold; width: 28%; color: #1F1F1F; }

        /* ----------------------------------------------------------
           Menu cell.
           ---------------------------------------------------------- */
        .menu-detail { font-size: 9px; color: #6B6963; }

        /* ----------------------------------------------------------
           Category heading inside an inventory table.
           ---------------------------------------------------------- */
        .category-heading td {
            background: #E8E8EC;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #1F1F1C;
            font-weight: bold;
            padding: 4px 6px;
            border-top: 1px solid #9A978F;
            border-bottom: 1px solid #9A978F;
        }

        /* ----------------------------------------------------------
           Footer — Prepared by block.
           ---------------------------------------------------------- */
        .prepared {
            margin-top: 28px;
            padding-top: 10px;
            border-top: 1px solid #E5E3DD;
        }
        .prepared-label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: #6B6963;
            margin-bottom: 4px;
        }
        .prepared-name { font-size: 11px; font-weight: bold; color: #1F1F1F; }
        .prepared-position { font-size: 9px; color: #6B6963; margin-top: 1px; }

        .generated-at {
            margin-top: 10px;
            font-size: 8px;
            color: #9A978F;
            letter-spacing: 0.03em;
        }
    </style>
</head>
<body>

    
    <div class="brand">
        <div class="brand-logo-wrap">
            <img src="<?php echo e(public_path('images/Woku_Logo.png')); ?>" alt="Woku Asian Food" class="brand-logo">
        </div>
        <div class="brand-name">WOKU ASIAN FOOD</div>
        <hr class="brand-rule">
    </div>

    
    <div class="report-band">
        <div class="title"><?php echo e($report['title']); ?></div>
        <div class="subtitle"><?php echo e($report['subtitle']); ?></div>
    </div>

    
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
                    <?php
                        $isHeading = is_string($row[0] ?? null) && str_starts_with($row[0], '__heading__');
                    ?>

                    <?php if($isHeading): ?>
                        <tr class="category-heading">
                            <td colspan="<?php echo e(count($table['columns'])); ?>">
                                <?php echo e(substr($row[0], strlen('__heading__'))); ?>

                            </td>
                        </tr>
                    <?php else: ?>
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
                    <?php endif; ?>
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

    
    <div class="prepared">
        <div class="prepared-label">Prepared by</div>
        <div class="prepared-name"><?php echo e($generatedBy); ?></div>
        <?php if(! empty($generatedByPosition)): ?>
            <div class="prepared-position"><?php echo e($generatedByPosition); ?></div>
        <?php endif; ?>
    </div>

    <div class="generated-at">
        Generated on <?php echo e($generatedAt->format('F j, Y \a\t g:i A')); ?>

    </div>

</body>
</html><?php /**PATH C:\Users\Admin\wokupos\resources\views/reports/pdf.blade.php ENDPATH**/ ?>