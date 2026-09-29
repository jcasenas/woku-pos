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
     <?php $__env->slot('header', null, []); ?> Home <?php $__env->endSlot(); ?>

    <?php
        $card = 'bg-woku-surface dark:bg-woku-surface-dark rounded-2xl border border-woku-border dark:border-woku-border-dark';
        $kpiLink = $card.' block p-5 transition hover:border-woku-red';
        $pillOn = 'bg-woku-red text-white';
        $pillOff = 'bg-woku-surface dark:bg-woku-surface-dark text-woku-muted border border-woku-border dark:border-woku-border-dark';
        $today = today()->toDateString();
    ?>

    
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <a href="<?php echo e(route('reports.index', ['report' => 'sales', 'period' => 'week', 'date' => $today])); ?>" class="<?php echo e($kpiLink); ?>">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Today's Revenue</p>
                    <p class="text-xs text-woku-muted mt-1">
                        <?php if($kpis['revenue_change'] === null): ?>
                            No sales yesterday to compare
                        <?php else: ?>
                            <?php echo e($kpis['revenue_change'] >= 0 ? '▲' : '▼'); ?> <?php echo e(abs($kpis['revenue_change'])); ?>% vs yesterday
                        <?php endif; ?>
                    </p>
                </div>
                <p class="text-2xl font-semibold tabular-nums text-right shrink-0">
                    ₱<?php echo e(number_format($kpis['revenue'], 2)); ?>

                </p>
            </div>
        </a>

        <a href="<?php echo e(route('audit.index', ['tab' => 'orders', 'from' => $today, 'to' => $today])); ?>" class="<?php echo e($kpiLink); ?>">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Orders Today</p>
                    <p class="text-xs text-woku-muted mt-1">See who handled them</p>
                </div>
                <p class="text-2xl font-semibold tabular-nums text-right shrink-0">
                    <?php echo e(number_format($kpis['orders'])); ?>

                </p>
            </div>
        </a>

        <a href="<?php echo e(route('reports.index', ['report' => 'best_sellers', 'period' => 'week', 'date' => $today])); ?>" class="<?php echo e($kpiLink); ?>">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Cups Sold Today</p>
                    <p class="text-xs text-woku-muted mt-1">See the best sellers</p>
                </div>
                <p class="text-2xl font-semibold tabular-nums text-right shrink-0">
                    <?php echo e(number_format($kpis['cups'])); ?>

                </p>
            </div>
        </a>

        <a href="<?php echo e(route('inventory.index', ['stock' => 'low'])); ?>" class="<?php echo e($kpiLink); ?>">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Low Stock Items</p>
                    <p class="text-xs text-woku-muted mt-1">
                        <?php echo e($low['ingredients']); ?> <?php echo e($low['ingredients'] === 1 ? 'ingredient' : 'ingredients'); ?>,
                        <?php echo e($low['drinks']); ?> <?php echo e($low['drinks'] === 1 ? 'drink' : 'drinks'); ?>

                    </p>
                </div>
                <p class="text-2xl font-semibold tabular-nums text-right shrink-0 <?php echo e($low['total'] > 0 ? 'text-woku-red' : ''); ?>">
                    <?php echo e(number_format($low['total'])); ?>

                </p>
            </div>
        </a>
    </div>

    
    <div class="<?php echo e($card); ?> p-5 mb-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-4">
                <h2 class="font-semibold">Sales &amp; Revenue</h2>

                <div class="hidden sm:flex items-center gap-4 text-xs text-woku-muted">
                    <span class="flex items-center gap-1.5">
                        <span class="inline-block w-3 h-3 rounded-sm" style="background-color: rgba(225, 56, 45, 0.85);"></span>
                        Revenue
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="inline-block w-3 h-1 rounded-full bg-woku-ink dark:bg-white"></span>
                        Orders
                    </span>
                </div>
            </div>
            <div class="flex gap-2">
                <?php $__currentLoopData = [7 => 'Last 7 Days', 30 => 'Last 30 Days']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $days => $rangeLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('dashboard', ['range' => $days])); ?>"
                       class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition <?php echo e($range === $days ? $pillOn : $pillOff); ?>"><?php echo e($rangeLabel); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>

        <div class="flex items-center justify-between text-[10px] uppercase tracking-wide text-woku-muted mb-1 px-[3.5rem]">
            <span>Revenue (₱)</span>
            <span>Orders</span>
        </div>

        <div class="text-woku-muted">
            <svg viewBox="0 0 <?php echo e($chart['width']); ?> <?php echo e($chart['height']); ?>" class="w-full h-auto" role="img"
                 aria-label="Revenue per day as bars and orders per day as a line">

                <?php $__currentLoopData = $chart['ticks']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tick): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <line x1="<?php echo e($chart['left']); ?>" x2="<?php echo e($chart['right']); ?>" y1="<?php echo e($tick['y']); ?>" y2="<?php echo e($tick['y']); ?>"
                          stroke="currentColor" stroke-opacity="0.15"/>
                    <text x="<?php echo e($chart['left'] - 8); ?>" y="<?php echo e($tick['y'] + 4); ?>" text-anchor="end" font-size="11" fill="currentColor"><?php echo e($tick['revenue']); ?></text>
                    <text x="<?php echo e($chart['right'] + 8); ?>" y="<?php echo e($tick['y'] + 4); ?>" text-anchor="start" font-size="11" fill="currentColor"><?php echo e($tick['orders']); ?></text>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <line x1="<?php echo e($chart['left']); ?>" x2="<?php echo e($chart['right']); ?>"
                      y1="<?php echo e($chart['baseline']); ?>" y2="<?php echo e($chart['baseline']); ?>"
                      stroke="currentColor" stroke-opacity="0.35"/>

                <?php $__currentLoopData = $chart['bars']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $bar): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <rect x="<?php echo e($bar['x']); ?>" y="<?php echo e($bar['y']); ?>" width="<?php echo e($bar['w']); ?>" height="<?php echo e($bar['h']); ?>" rx="2" fill="#E1382D" fill-opacity="0.85">
                        <title><?php echo e($bar['tip']); ?></title>
                    </rect>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <g class="text-woku-ink dark:text-white">
                    <polyline points="<?php echo e($chart['line']); ?>" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                    <?php $__currentLoopData = $chart['dots']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dot): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <circle cx="<?php echo e($dot['x']); ?>" cy="<?php echo e($dot['y']); ?>" r="3" fill="currentColor"/>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </g>

                <?php $__currentLoopData = $chart['x_labels']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $xLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <text x="<?php echo e($xLabel['x']); ?>" y="<?php echo e($chart['baseline'] + 20); ?>" text-anchor="middle" font-size="11" fill="currentColor"><?php echo e($xLabel['text']); ?></text>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </svg>
        </div>

        <div class="grid grid-cols-3 gap-3 mt-4">
            <div class="rounded-xl bg-woku-bg dark:bg-white/5 px-4 py-3">
                <div class="flex items-baseline justify-between gap-3">
                    <p class="text-xs text-woku-muted uppercase tracking-wide">Revenue</p>
                    <p class="text-lg font-semibold tabular-nums text-right">₱<?php echo e(number_format($chart['totals']['revenue'], 2)); ?></p>
                </div>
            </div>
            <div class="rounded-xl bg-woku-bg dark:bg-white/5 px-4 py-3">
                <div class="flex items-baseline justify-between gap-3">
                    <p class="text-xs text-woku-muted uppercase tracking-wide">Orders</p>
                    <p class="text-lg font-semibold tabular-nums text-right"><?php echo e(number_format($chart['totals']['orders'])); ?></p>
                </div>
            </div>
            <div class="rounded-xl bg-woku-bg dark:bg-white/5 px-4 py-3">
                <div class="flex items-baseline justify-between gap-3">
                    <p class="text-xs text-woku-muted uppercase tracking-wide">Average Per Day</p>
                    <p class="text-lg font-semibold tabular-nums text-right">₱<?php echo e(number_format($chart['totals']['average'], 2)); ?></p>
                </div>
            </div>
        </div>
    </div>

    
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">

        
        <div class="<?php echo e($card); ?> p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Expiring Soon</p>
                <a href="<?php echo e(route('inventory.index', ['category' => 'raw'])); ?>" class="text-xs text-woku-muted hover:text-woku-red">View all</a>
            </div>
            <div class="space-y-2 text-sm">
                <?php $__empty_1 = true; $__currentLoopData = $nearExpiry['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="flex justify-between gap-3">
                        <span class="font-medium"><?php echo e($row['ingredient']->ingredient_name); ?></span>
                        <span class="text-right whitespace-nowrap tabular-nums">
                            <?php if($row['expired']): ?>
                                <span class="text-woku-red">Expired</span>
                            <?php elseif($row['days_left'] === 0): ?>
                                <span class="text-amber-600">Today</span>
                            <?php else: ?>
                                <span class="text-amber-600"><?php echo e($row['days_left']); ?> <?php echo e($row['days_left'] === 1 ? 'day' : 'days'); ?></span>
                            <?php endif; ?>
                            <span class="text-xs text-woku-muted block">
                                <?php echo e(rtrim(rtrim(number_format($row['quantity'], 2), '0'), '.')); ?> <?php echo e($row['unit']); ?>

                            </span>
                        </span>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-woku-muted">Nothing expiring soon.</p>
                <?php endif; ?>
            </div>
        </div>

        
        <div class="<?php echo e($card); ?> p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Low Stock</p>
                <a href="<?php echo e(route('inventory.index', ['stock' => 'low'])); ?>" class="text-xs text-woku-muted hover:text-woku-red">View all</a>
            </div>
            <div class="space-y-2 text-sm">
                <?php $__empty_1 = true; $__currentLoopData = $low['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ingredient): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="flex justify-between gap-3">
                        <span class="font-medium"><?php echo e($ingredient->ingredient_name); ?></span>
                        <span class="tabular-nums <?php echo e($ingredient->current_stock <= 0 ? 'text-woku-red' : 'text-amber-600'); ?>">
                            <?php echo e(rtrim(rtrim(number_format($ingredient->current_stock, 2), '0'), '.')); ?> <?php echo e($ingredient->unit); ?>

                        </span>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-woku-muted">Everything is stocked.</p>
                <?php endif; ?>
            </div>
        </div>

        
        <div class="<?php echo e($card); ?> p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Recent Orders</p>
                <a href="<?php echo e(route('audit.index', ['tab' => 'orders'])); ?>" class="text-xs text-woku-muted hover:text-woku-red">View all</a>
            </div>
            <div class="space-y-2 text-sm">
                <?php $__empty_1 = true; $__currentLoopData = $recentOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <a href="<?php echo e(route('receipts.show', $order)); ?>" class="flex justify-between gap-3 hover:text-woku-red">
                        <span>
                            <span class="font-medium">#<?php echo e($order->order_number); ?></span>
                            <span class="text-woku-muted"> · <?php echo e($order->cashier?->name ?? '—'); ?></span>
                        </span>
                        <span class="text-right whitespace-nowrap tabular-nums">
                            ₱<?php echo e(number_format($order->total, 2)); ?>

                            <span class="text-xs text-woku-muted block"><?php echo e($order->items_sum_quantity); ?> cups</span>
                        </span>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-woku-muted">No orders yet.</p>
                <?php endif; ?>
            </div>
        </div>

        
        <div class="<?php echo e($card); ?> p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Top Sellers Today</p>
                <a href="<?php echo e(route('reports.index', ['report' => 'best_sellers'])); ?>" class="text-xs text-woku-muted hover:text-woku-red">Report</a>
            </div>
            <div class="space-y-2 text-sm">
                <?php $__empty_1 = true; $__currentLoopData = $topSellers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $seller): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="flex justify-between gap-3">
                        <span class="font-medium"><?php echo e($seller['menu_name']); ?></span>
                        <span class="text-right whitespace-nowrap tabular-nums">
                            <?php echo e($seller['cups']); ?> <?php echo e($seller['cups'] === 1 ? 'cup' : 'cups'); ?>

                            <span class="text-xs text-woku-muted block">₱<?php echo e(number_format($seller['revenue'], 2)); ?></span>
                        </span>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-woku-muted">No sales today.</p>
                <?php endif; ?>
            </div>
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
<?php endif; ?><?php /**PATH C:\Users\Admin\wokupos\resources\views/dashboard/index.blade.php ENDPATH**/ ?>