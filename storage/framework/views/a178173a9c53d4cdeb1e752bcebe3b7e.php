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
     <?php $__env->slot('header', null, []); ?> Inventory <?php $__env->endSlot(); ?>

    <?php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');

        $input = 'w-full rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark '
                . 'text-woku-ink dark:text-white text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-surface-dark dark:text-white';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';
        $modal = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/10 shadow-xl '
               . 'w-full max-w-lg p-4 sm:p-5 max-h-[90vh] overflow-y-auto';
        $pillOn = 'bg-woku-red text-white';
        $pillOff = 'bg-white dark:bg-woku-surface-dark text-woku-muted border border-black/5 dark:border-white/5';

        // Tabs mirror the ingredient categories. Order is the same as the
        // enum in the migration: raw → condiments → beverages → disposables.
        $tabs = ['' => 'All', 'condiments' => 'Condiments', 'raw' => 'Raw', 'beverages' => 'Beverages', 'disposables' => 'Disposables'];
        $units = ['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack', 'bundle'];

        $stockParam = $stockParam ?? null;

        // Stock filter definitions. Each entry carries the exact query
        // parameters it needs — built from scratch, not merged into the
        // current query string. That's what makes clicking any item
        // idempotent: "All stock levels" drops the archived flag, and
        // Archived drops the stock flag, so the two can never stack.
        //
        // Mutually exclusive in the UI because a stock-level filter and
        // the archived switch describe different things — a table can't
        // sensibly be "Low Stock" AND "Archived" at once.
        $stockFilters = [
            ''         => ['label' => 'All stock levels', 'params' => ['category' => $category]],
            'low'      => ['label' => 'Low Stock',        'params' => ['category' => $category, 'stock' => 'low']],
            'out'      => ['label' => 'Out of Stock',     'params' => ['category' => $category, 'stock' => 'out']],
            'expiring' => ['label' => 'Near Expiry',      'params' => ['category' => $category, 'stock' => 'expiring']],
        ];

        // Archived is a sibling switch, not a stock level. Clicking it
        // drops any active stock-level filter.
        $archivedParams = ['category' => $category, 'archived' => 1];

        $ingredientsForJs = $ingredients->mapWithKeys(fn ($i) => [$i->ingredient_id => [
            'id' => $i->ingredient_id,
            'name' => $i->ingredient_name,
            'category' => $i->category,
            'unit' => $i->unit,
            'stock_unit' => $i->stock_unit,
            'stock_unit_factor' => (float) $i->stock_unit_factor,
            'current_stock' => (float) $i->current_stock,
            'stock_threshold' => (float) $i->stock_threshold,
        ]]);

        // Search catalog: only id and lowercase name. Kept as a flat list
        // so the Alpine filter can walk it cheaply.
        $searchCatalog = $ingredients->map(fn ($i) => [
            'id' => $i->ingredient_id,
            'name' => strtolower($i->ingredient_name),
        ])->values();

        $expiryWarnings = $ingredients
            ->where('category', 'raw')
            ->mapWithKeys(function ($i) {
                $days = $i->daysUntilExpiry();
                if (is_null($days) || $days > \App\Services\DashboardService::EXPIRY_WARNING_DAYS) {
                    return [];
                }
                return [$i->ingredient_id => $days];
            });

        $reopenModal = old('ingredient_name') !== null;
        $formState = [
            'id' => old('editing_id') ?: null,
            'name' => old('ingredient_name', ''),
            'category' => old('category', 'raw'),
            'unit' => old('unit', 'pc'),
            'stock_unit' => old('stock_unit', ''),
            'stock_unit_factor' => old('stock_unit_factor', 1),
            'current_stock' => old('current_stock', 0),
            'original_quantity' => old('original_quantity', 0),
            'stock_threshold' => old('stock_threshold', 0),
            'adjustment_reason' => old('adjustment_reason', ''),
        ];

        $storeUrl = route('inventory.store');
        $updateUrl = route('inventory.update', ['ingredient' => '__ID__']);

        // Copy shown above the table so the user knows what "view" they're in.
        $viewLabel = match (true) {
            $outOnly      => 'Showing out-of-stock ingredients only.',
            $lowOnly      => 'Showing ingredients that are low but not yet out.',
            $expiringOnly => 'Showing raw ingredients nearing expiry.',
            $showArchived => 'Showing archived ingredients.',
            default       => null,
        };

        // Label shown on the collapsed dropdown trigger. Archived takes
        // priority because clicking it drops any stock-level filter, so
        // it's the only thing that can be "on" while it's on.
        $stockTriggerLabel = match (true) {
            $showArchived => 'Archived',
            $outOnly      => 'Out of Stock',
            $lowOnly      => 'Low Stock',
            $expiringOnly => 'Near Expiry',
            default       => 'All stock levels',
        };
        $stockFilterActive = $lowOnly || $outOnly || $expiringOnly || $showArchived;
    ?>

    <?php echo $__env->make('inventory._tabs', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <?php if(session('status')): ?>
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
            <?php echo e(session('status')); ?>

        </div>
    <?php endif; ?>

    <div x-data="inventoryApp()">

        <style>
            .inv-toolbar { display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1.5rem; }
            @media (min-width: 640px) {
                .inv-toolbar { flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem 2rem; }
            }
            .inv-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; }
            .inv-actions { display: flex; align-items: center; gap: 0.75rem; }
            .inv-divider { width: 1px; height: 1.5rem; margin: 0 0.75rem; background: currentColor; opacity: 0.15; display: none; }
            @media (min-width: 640px) {
                .inv-divider { display: block; }
            }
            .inv-label { margin-right: 0.25rem; }
            .inv-chip { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.375rem 0.875rem; border-radius: 9999px;
                        font-size: 0.875rem; font-weight: 500; white-space: nowrap; transition: background-color .15s, color .15s; }
            .inv-chip.is-on { color: #E1382D; border-color: rgba(225, 56, 45, 0.45); background: rgba(225, 56, 45, 0.08); }
        </style>

        <div class="inv-toolbar">
            <div class="inv-filters">
                <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $tabLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('inventory.index', array_filter(['category' => $key, 'archived' => $showArchived ? 1 : null, 'stock' => $stockParam]))); ?>"
                       class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition <?php echo e(($category ?? '') === $key ? $pillOn : $pillOff); ?>">
                        <?php echo e($tabLabel); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <span class="inv-divider" aria-hidden="true"></span>

                
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open"
                            aria-haspopup="true" :aria-expanded="open"
                            class="inv-chip border transition
                                   <?php echo e($stockFilterActive
                                        ? 'is-on'
                                        : 'border-black/25 dark:border-white/30 text-woku-muted dark:text-white/70 hover:text-woku-red'); ?>">
                        <span>Show:&nbsp;<span class="font-semibold"><?php echo e($stockTriggerLabel); ?></span></span>
                        <svg viewBox="0 0 24 24" class="w-3.5 h-3.5 transition-transform" :class="open ? 'rotate-180' : ''"
                             fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 9l6 6 6-6"/>
                        </svg>
                    </button>

                    <div x-show="open" x-cloak x-transition.origin.top.left
                         class="absolute z-30 mt-2 min-w-[13rem] rounded-xl border border-black/10 dark:border-white/10 bg-white dark:bg-woku-surface-dark shadow-lg overflow-hidden">
                        <?php $__currentLoopData = $stockFilters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $filter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                // Checkmark shows only when this item is the
                                // active state. Stock items are "active" only
                                // when archived is off — the two flags are
                                // mutually exclusive in the UI, so a stock
                                // item can never look active while archived
                                // is on.
                                $isActive = ! $showArchived
                                    && (($key === '' && ! $stockFilterActive) || ($key !== '' && $stockParam === $key));
                            ?>
                            <a href="<?php echo e(route('inventory.index', array_filter($filter['params']))); ?>"
                               @click="open = false"
                               class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm transition
                                      <?php echo e($isActive ? 'text-woku-red font-medium' : 'text-woku-ink dark:text-white hover:bg-black/5 dark:hover:bg-white/5'); ?>">
                                <span><?php echo e($filter['label']); ?></span>
                                <?php if($isActive): ?>
                                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 12.5l4.5 4.5L19 7"/>
                                    </svg>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                        <div class="border-t border-black/5 dark:border-white/5"></div>

                        
                        <a href="<?php echo e(route('inventory.index', array_filter($archivedParams))); ?>"
                           @click="open = false"
                           class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm transition
                                  <?php echo e($showArchived ? 'text-woku-red font-medium' : 'text-woku-ink dark:text-white hover:bg-black/5 dark:hover:bg-white/5'); ?>">
                            <span>Archived</span>
                            <?php if($showArchived): ?>
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 12.5l4.5 4.5L19 7"/>
                                </svg>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </div>

            <div class="inv-actions">
                <button type="button" @click="openAdd()"
                        class="px-4 py-2 rounded-lg text-sm font-medium border border-black/25 dark:border-white/30 text-woku-muted dark:text-white/70 hover:text-woku-red">
                    + Add Ingredient
                </button>
                <a href="<?php echo e(route('inventory.restock')); ?>"
                   class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">
                    Restock
                </a>
            </div>
        </div>

        
        <?php if($viewLabel): ?>
            <p class="mb-4 text-sm text-woku-muted"><?php echo e($viewLabel); ?></p>
        <?php endif; ?>

        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
            <div class="<?php echo e($card); ?> p-4 sm:p-5">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-3">Recent restocks</p>
                <div class="space-y-2 text-sm">
                    <?php $__empty_1 = true; $__currentLoopData = $recentRestocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div class="flex flex-wrap justify-between gap-x-3 gap-y-1">
                            <span class="min-w-0">
                                <?php echo e($t->ingredient?->ingredient_name ?? '—'); ?>

                                <span class="text-woku-muted">+<?php echo e($fmt($t->quantity)); ?> <?php echo e($t->unit); ?></span>
                            </span>
                            <span class="text-xs text-woku-muted whitespace-nowrap">
                                <?php echo e($t->transaction_date->format('M j')); ?> &middot; <?php echo e($t->user?->name ?? '—'); ?>

                            </span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="text-woku-muted">Nothing yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="<?php echo e($card); ?> p-4 sm:p-5">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-3">Recent stock counts</p>
                <div class="space-y-2 text-sm">
                    <?php $__empty_1 = true; $__currentLoopData = $recentCounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php $c = $t->stockCount; ?>
                        <div>
                            <div class="flex flex-wrap justify-between gap-x-3 gap-y-1">
                                <span class="min-w-0">
                                    <?php echo e($t->ingredient?->ingredient_name ?? '—'); ?>

                                    <?php if($c): ?>
                                        <span class="text-woku-muted">
                                            <?php echo e($fmt($c->system_est_quantity)); ?> &rarr; <?php echo e($fmt($c->counted_quantity)); ?> <?php echo e($t->unit); ?>

                                        </span>
                                    <?php endif; ?>
                                </span>
                                <span class="text-xs text-woku-muted whitespace-nowrap">
                                    <?php echo e($t->created_at->format('M j, g:i A')); ?> &middot; <?php echo e($t->user?->name ?? '—'); ?>

                                </span>
                            </div>
                            <?php if($c && $c->remarks): ?>
                                <p class="text-xs text-woku-muted"><?php echo e($c->remarks); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="text-woku-muted">Nothing yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        
        <div class="mb-4">
            <div class="relative max-w-md">
                <svg viewBox="0 0 24 24" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-woku-muted pointer-events-none"
                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>
                </svg>
                <input type="text" x-model="query" placeholder="Search ingredients&hellip;"
                    autocomplete="off" autocorrect="off" spellcheck="false"
                    class="<?php echo e($input); ?> pl-9 pr-10 h-10">
                <button type="button" x-show="query !== ''" x-cloak
                        @click="query = ''"
                        class="absolute top-1/2 -translate-y-1/2 flex items-center justify-center w-6 h-6 rounded-full text-woku-muted hover:text-woku-red"
                        style="right: 0.5rem;"
                        title="Clear search" aria-label="Clear search">
                    <svg viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                        <path d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="<?php echo e($card); ?> overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                        <th class="px-4 py-3 font-medium">Ingredient</th>
                        <th class="px-4 py-3 font-medium hidden md:table-cell">Category</th>
                        <th class="px-4 py-3 font-medium text-right">On hand</th>
                        <th class="px-4 py-3 font-medium text-right hidden sm:table-cell">Min</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $ingredients; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $out = (float) $i->current_stock <= 0;
                            $low = ! $out && $i->isLowStock();
                            $daysToExpiry = $expiryWarnings[$i->ingredient_id] ?? null;
                        ?>
                        <tr class="border-b border-black/5 dark:border-white/5 last:border-0"
                            x-show="matches(<?php echo e($i->ingredient_id); ?>)">
                            <td class="px-4 py-3">
                                <span class="font-medium"><?php echo e($i->ingredient_name); ?></span>
                                <?php if($out): ?>
                                    <span class="ml-1.5 woku-badge-danger">Out of stock</span>
                                <?php elseif($low): ?>
                                    <span class="ml-1.5 woku-badge-warn">Low</span>
                                <?php endif; ?>
                                <?php if(! is_null($daysToExpiry)): ?>
                                    <?php if($daysToExpiry < 0): ?>
                                        <span class="ml-1.5 woku-badge-danger">Expired</span>
                                    <?php elseif($daysToExpiry === 0): ?>
                                        <span class="ml-1.5 woku-badge-warn">Expires today</span>
                                    <?php else: ?>
                                        <span class="ml-1.5 woku-badge-warn"><?php echo e($daysToExpiry); ?>d to expiry</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-woku-muted hidden md:table-cell"><?php echo e($tabs[$i->category] ?? $i->category); ?></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap"><?php echo e($fmt($i->current_stock)); ?> <?php echo e($i->unit); ?></td>
                            <td class="px-4 py-3 text-right text-woku-muted hidden sm:table-cell"><?php echo e($fmt($i->stock_threshold)); ?></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <?php if($showArchived): ?>
                                    <form method="POST" action="<?php echo e(route('inventory.unarchive', $i)); ?>" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                        <button type="submit" class="text-xs text-woku-muted dark:text-white/70 hover:text-woku-red">Restore</button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" @click="openEdit(<?php echo e($i->ingredient_id); ?>)" class="text-xs text-woku-muted dark:text-white/70 hover:text-woku-red mr-3">Edit</button>
                                    <form method="POST" action="<?php echo e(route('inventory.archive', $i)); ?>" class="inline"
                                          onsubmit="return confirm('Archive this ingredient?')">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                        <button type="submit" class="text-xs text-woku-muted dark:text-white/70 hover:text-woku-red">Archive</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-woku-muted">
                                <?php if($outOnly): ?>
                                    Nothing is out of stock right now.
                                <?php elseif($lowOnly): ?>
                                    Nothing is running low right now.
                                <?php elseif($expiringOnly): ?>
                                    Nothing is close to expiring right now.
                                <?php elseif($showArchived): ?>
                                    No archived ingredients.
                                <?php else: ?>
                                    No ingredients in this view.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>

                    
                    <tr x-show="query !== '' && visibleCount === 0" x-cloak>
                        <td colspan="5" class="px-4 py-8 text-center text-woku-muted">
                            No ingredients match &ldquo;<span class="font-medium text-woku-ink dark:text-white" x-text="query"></span>&rdquo;.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <?php if($lowOnly && $lowCans->isNotEmpty()): ?>
            <div class="<?php echo e($card); ?> p-4 sm:p-5 mt-5">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Drinks Running Low</p>
                    <a href="<?php echo e(route('products.index', ['category' => 'canned_drink'])); ?>" class="text-xs text-woku-muted dark:text-white/70 hover:text-woku-red">Open Products</a>
                </div>
                <div class="space-y-2 text-sm">
                    <?php $__currentLoopData = $lowCans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $drink): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="flex justify-between gap-3">
                            <span class="font-medium"><?php echo e($drink->ingredient_name); ?></span>
                            <span class="<?php echo e((float) $drink->current_stock <= 0 ? 'text-woku-red' : 'text-amber-600'); ?>">
                                <?php echo e($fmt($drink->current_stock)); ?> <?php echo e((float) $drink->current_stock === 1.0 ? 'can' : 'cans'); ?>

                            </span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        <?php endif; ?>

        <div x-show="open" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3 sm:p-4"
             @click.self="open = false" @keydown.escape.window="open = false">
            <form method="POST" :action="formAction" class="<?php echo e($modal); ?>">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="editing_id" :value="form.id ?? ''">
                <template x-if="form.id">
                    <div>
                        <input type="hidden" name="_method" value="PUT">
                        <input type="hidden" name="original_quantity" :value="form.original_quantity">
                    </div>
                </template>

                <h3 class="font-semibold mb-4" x-text="form.id ? 'Edit Ingredient' : 'Add Ingredient'"></h3>

                <?php if($errors->any()): ?>
                    <p class="mb-3 text-sm rounded-lg border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20 px-3 py-2"><?php echo e($errors->first()); ?></p>
                <?php endif; ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="<?php echo e($label); ?>">Name</label>
                        <input type="text" name="ingredient_name" x-model="form.name" required class="<?php echo e($input); ?>">
                    </div>

                    <div>
                        <label class="<?php echo e($label); ?>">Category</label>
                        <select name="category" x-model="form.category" class="<?php echo e($select); ?>">
                            <option value="raw" class="<?php echo e($option); ?>">Raw</option>
                            <option value="condiments" class="<?php echo e($option); ?>">Condiments</option>
                            <option value="beverages" class="<?php echo e($option); ?>">Beverages</option>
                            <option value="disposables" class="<?php echo e($option); ?>">Disposables</option>
                        </select>
                    </div>

                    <div>
                        <label class="<?php echo e($label); ?>">Recipe unit</label>
                        <select name="unit" x-model="form.unit" class="<?php echo e($select); ?>">
                            <?php $__currentLoopData = $units; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($u); ?>" class="<?php echo e($option); ?>"><?php echo e($u); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <p class="text-xs text-woku-muted mt-1">How recipes measure this ingredient.</p>
                    </div>

                    <div>
                        <label class="<?php echo e($label); ?>">Count unit</label>
                        <select name="stock_unit" x-model="form.stock_unit" class="<?php echo e($select); ?>">
                            <option value="" class="<?php echo e($option); ?>">Same as recipe unit</option>
                            <?php $__currentLoopData = $units; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($u); ?>" class="<?php echo e($option); ?>"><?php echo e($u); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <p class="text-xs text-woku-muted mt-1">How the cashier counts it on the shelf.</p>
                    </div>

                    
                    <div x-show="form.stock_unit" x-cloak>
                        <label class="<?php echo e($label); ?>">Factor</label>
                        <input type="number" step="0.000001" min="0.000001" name="stock_unit_factor"
                               x-model="form.stock_unit_factor" class="<?php echo e($input); ?>">
                        <p class="text-xs text-woku-muted mt-1">
                            1 <span x-text="form.stock_unit || 'unit'"></span> =
                            <span x-text="trimFactor(form.stock_unit_factor)"></span> <span x-text="form.unit"></span>
                        </p>
                    </div>

                    <div>
                        <label class="<?php echo e($label); ?>" x-text="form.id ? 'Current stock' : 'Opening stock'"></label>
                        <input type="number" step="0.01" min="0" name="current_stock" x-model="form.current_stock" required class="<?php echo e($input); ?>">
                        <p class="text-xs text-woku-muted mt-1">Entered in the recipe unit (<span x-text="form.unit"></span>).</p>
                    </div>

                    <div>
                        <label class="<?php echo e($label); ?>">Low-stock threshold</label>
                        <input type="number" step="0.01" min="0" name="stock_threshold" x-model="form.stock_threshold" required class="<?php echo e($input); ?>">
                        <p class="text-xs text-woku-muted mt-1">Also in the recipe unit.</p>
                    </div>

                    <div class="sm:col-span-2" x-show="quantityEdited">
                        <label class="<?php echo e($label); ?>">Reason for changing stock</label>
                        <input type="text" name="adjustment_reason" x-model="form.adjustment_reason" maxlength="255"
                               :required="quantityEdited" placeholder="e.g. Physical count, spoilage, spill"
                               class="<?php echo e($input); ?>">
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 mt-5">
                    <button type="button" @click="open = false"
                            class="w-full sm:w-auto px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Cancel</button>
                    <button type="submit"
                            class="w-full sm:w-auto px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">Save</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('inventoryApp', () => ({
                ingredients: <?php echo json_encode($ingredientsForJs, 15, 512) ?>,
                catalog: <?php echo json_encode($searchCatalog, 15, 512) ?>,
                open: <?php echo json_encode($reopenModal, 15, 512) ?>,
                form: <?php echo json_encode($formState, 15, 512) ?>,
                storeUrl: <?php echo json_encode($storeUrl, 15, 512) ?>,
                updateUrl: <?php echo json_encode($updateUrl, 15, 512) ?>,
                query: '',

                get formAction() {
                    return this.form.id ? this.updateUrl.replace('__ID__', this.form.id) : this.storeUrl;
                },

                get quantityEdited() {
                    return !!this.form.id
                        && Number(this.form.current_stock) !== Number(this.form.original_quantity);
                },

                // Factor values can have up to 6 decimal places in storage
                // (0.142857). Display them trimmed so the hint next to the
                // factor input reads "1 g = 0.142857 tbsp" instead of
                // "1 g = 0.142857000000 tbsp". Whole numbers (10, 14, 128)
                // come out as "10", "14", "128".
                trimFactor(value) {
                    const n = Number(value);
                    if (! isFinite(n) || n === 0) return '0';
                    return String(parseFloat(n.toFixed(6)));
                },

                get visibleCount() {
                    if (this.query.trim() === '') {
                        return this.catalog.length;
                    }
                    const q = this.query.trim().toLowerCase();
                    return this.catalog.filter(i => i.name.includes(q)).length;
                },

                matches(id) {
                    if (this.query.trim() === '') return true;
                    const q = this.query.trim().toLowerCase();
                    const row = this.catalog.find(i => i.id === id);
                    return row ? row.name.includes(q) : true;
                },

                openAdd() {
                    this.form = {
                        id: null, name: '', category: 'raw', unit: 'pc',
                        stock_unit: '', stock_unit_factor: 1,
                        current_stock: 0, original_quantity: 0, stock_threshold: 0,
                        adjustment_reason: '',
                    };
                    this.open = true;
                },

                openEdit(id) {
                    const i = this.ingredients[id];
                    this.form = {
                        id: i.id, name: i.name, category: i.category, unit: i.unit,
                        stock_unit: i.stock_unit || '',
                        stock_unit_factor: i.stock_unit_factor || 1,
                        current_stock: i.current_stock, original_quantity: i.current_stock,
                        stock_threshold: i.stock_threshold, adjustment_reason: '',
                    };
                    this.open = true;
                },
            }));
        });
    </script>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\Users\Admin\wokupos\resources\views/inventory/index.blade.php ENDPATH**/ ?>