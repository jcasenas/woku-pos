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
     <?php $__env->slot('header', null, []); ?> <?php echo e(auth()->user()->isCashier() ? 'End-of-Shift Report' : 'Reports'); ?> <?php $__env->endSlot(); ?>

    <?php
        $isCashier = auth()->user()->isCashier();

        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
                . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
                . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark '
                . 'text-woku-ink dark:text-white text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';

        // Primary export buttons — solid red, matching the app's
        // main-action treatment (Confirm Order, Apply, Save).
        $button = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                . 'bg-woku-red hover:bg-woku-red-dark text-white transition';

        $option = 'dark:bg-woku-surface-dark dark:text-white';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';

        $reportOptions = [
            'sales' => 'Sales',
            'best_sellers' => 'Best Sellers',
            'inventory_cost' => 'Inventory Cost',
            'stock_variance' => 'Stock Variance',
            'shift' => 'End-of-Shift',
        ];

        $reportKey = $filters['report'];
        $exportQuery = array_filter([
            'report' => $filters['report'],
            'period' => $filters['period'],
            'date' => $filters['date']->toDateString(),
            'cashier_id' => $filters['cashier_id'],
        ]);
    ?>

    
    <form method="GET" action="<?php echo e(route('reports.index')); ?>"
          x-data="{
              report: '<?php echo e($reportKey); ?>',
              period: '<?php echo e($filters['period']); ?>',
              pickedDate: '<?php echo e($filters['date']->toDateString()); ?>',

              get resolvedRangeLabel() {
                  if (! this.pickedDate) return '';
                  const d = new Date(this.pickedDate + 'T00:00:00');
                  const fmt = (date) => date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

                  if (this.period === 'month') {
                      const start = new Date(d.getFullYear(), d.getMonth(), 1);
                      const end = new Date(d.getFullYear(), d.getMonth() + 1, 0);
                      return 'Month of ' + start.toLocaleDateString('en-US', { month: 'long', year: 'numeric' }) +
                             ' (' + fmt(start) + ' – ' + fmt(end) + ')';
                  }

                  const day = d.getDay() === 0 ? 7 : d.getDay();
                  const start = new Date(d);
                  start.setDate(d.getDate() - day + 1);
                  const end = new Date(start);
                  end.setDate(start.getDate() + 6);

                  return 'Week of ' + start.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) +
                         ' – ' + fmt(end);
              },
          }"
          class="mb-5">

        
        <div class="flex flex-nowrap items-end gap-3 overflow-x-auto pb-1">

            <?php if (! ($isCashier)): ?>
                <div class="min-w-[10rem] shrink-0">
                    <label class="<?php echo e($label); ?>">Report</label>
                    <select name="report" x-model="report" @change="$el.form.submit()" class="<?php echo e($select); ?>">
                        <?php $__currentLoopData = $reportOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $text): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($value); ?>" class="<?php echo e($option); ?>"><?php echo e($text); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div x-show="report !== 'shift'" class="min-w-[8rem] shrink-0">
                    <label class="<?php echo e($label); ?>">Period</label>
                    <select name="period" x-model="period" @change="$el.form.submit()" class="<?php echo e($select); ?>">
                        <option value="week" class="<?php echo e($option); ?>">Weekly</option>
                        <option value="month" class="<?php echo e($option); ?>">Monthly</option>
                    </select>
                </div>
            <?php endif; ?>

            
            <?php if (! ($isCashier)): ?>
                <div class="shrink-0">
                    <label class="<?php echo e($label); ?>">Date</label>
                    <input type="date" name="date" x-model="pickedDate" @change="$el.form.submit()" class="<?php echo e($input); ?>">
                </div>
            <?php endif; ?>

            <?php if (! ($isCashier)): ?>
                <div x-show="report === 'shift'" class="min-w-[10rem] shrink-0">
                    <label class="<?php echo e($label); ?>">Cashier</label>
                    <select name="cashier_id" @change="$el.form.submit()" class="<?php echo e($select); ?>">
                        <option value="" class="<?php echo e($option); ?>">All Staff</option>
                        <?php $__currentLoopData = $staff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $person): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($person->user_id); ?>" class="<?php echo e($option); ?>" <?php echo e((int) $filters['cashier_id'] === $person->user_id ? 'selected' : ''); ?>><?php echo e($person->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
            <?php endif; ?>

            
            <div class="flex-1 min-w-[1rem]"></div>

            
            <a href="<?php echo e(route('reports.export', ['format' => 'pdf'] + $exportQuery)); ?>" class="<?php echo e($button); ?> shrink-0">Export PDF</a>
            <?php if (! ($isCashier)): ?>
                <a href="<?php echo e(route('reports.export', ['format' => 'xlsx'] + $exportQuery)); ?>" class="<?php echo e($button); ?> shrink-0">Export Excel</a>
            <?php endif; ?>
        </div>

        
        <p x-show="report !== 'shift'" x-cloak
           class="text-xs text-woku-muted mt-2"
           x-text="resolvedRangeLabel"></p>
    </form>

    <?php if($errors->any()): ?>
        <div class="mb-4 text-sm text-woku-red bg-red-50 dark:bg-red-500/10 rounded-lg px-4 py-2.5 border border-red-200 dark:border-red-500/20">
            <?php echo e($errors->first()); ?>

        </div>
    <?php endif; ?>

    
    <?php echo $__env->make('reports._report', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    
    <div class="<?php echo e($card); ?> mt-5 overflow-hidden">

        
        <div class="px-5 py-3 border-b border-black/10 dark:border-white/10 bg-woku-bg dark:bg-white/5 flex items-center justify-between">
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Recent Exports</p>
            <p class="text-xs text-woku-muted"><?php echo e($history->count()); ?> <?php echo e(\Illuminate\Support\Str::plural('entry', $history->count())); ?></p>
        </div>

        
        <div class="divide-y divide-black/10 dark:divide-white/10">
            <?php $__empty_1 = true; $__currentLoopData = $history; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="px-5 py-3 flex items-center justify-between gap-4 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition">
                    <div class="min-w-0">
                        <p class="text-sm font-medium truncate">
                            <?php echo e(\App\Services\ReportService::TYPE_LABELS[$item->report_type]); ?>

                        </p>
                        <p class="text-xs text-woku-muted">
                            <?php echo e($item->period_start->isSameDay($item->period_end)
                                ? $item->period_start->format('M j, Y')
                                : $item->period_start->format('M j').' – '.$item->period_end->format('M j, Y')); ?>

                            &middot; <?php echo e($item->generated_at->format('M j, g:i A')); ?>

                            &middot; <?php echo e($item->generatedBy->name); ?>

                        </p>
                    </div>
                    <a href="<?php echo e(route('reports.download', $item)); ?>"
                       class="shrink-0 text-xs font-medium text-woku-muted dark:text-white/70 hover:text-woku-red transition">
                        Download &rarr;
                    </a>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="px-5 py-8 text-center text-sm text-woku-muted">
                    Nothing exported yet.
                </div>
            <?php endif; ?>
        </div>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\Users\Admin\wokupos\resources\views/reports/index.blade.php ENDPATH**/ ?>