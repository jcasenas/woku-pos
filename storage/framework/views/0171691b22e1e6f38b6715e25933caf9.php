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
     <?php $__env->slot('header', null, []); ?> Audit <?php $__env->endSlot(); ?>

    <?php
        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark '
                . 'text-woku-ink dark:text-white text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-surface-dark dark:text-white';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';

        // Card outline bumped to match the Report and Inventory modules.
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/[0.08] dark:border-white/5';

        $primary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-white transition';

        // Table header row band. Same treatment across every table in
        // the app: light grey fill, stronger bottom border.
        $thead = 'text-left text-xs uppercase tracking-wide text-woku-muted bg-woku-band dark:bg-white/[0.06] border-b border-black/[0.08] dark:border-white/5';

        // Category-style section band used for the "By Cashier" and
        // "All Orders" labels, matching the Products page's in-page
        // category dividers.
        $band = 'bg-woku-bg dark:bg-white/[0.04] border-y border-black/[0.06] dark:border-white/5 px-4 py-2 rounded-lg mb-3';

        $tabs = ['orders' => 'Orders', 'voids' => 'Voids', 'logins' => 'Logins', 'activity' => 'Activity'];
        $roleLabels = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'cashier' => 'Cashier'];
        $methods = ['cash' => 'Cash', 'gcash' => 'GCash'];

        // Query string to carry across tab switches. `date` is only
        // meaningful for the Orders tab; from/to for the others. We
        // keep whichever is set so the filter state survives a tab click.
        $keep = array_filter([
            'from' => $formFrom ?? null,
            'to' => $formTo ?? null,
            'date' => $formDate ?? null,
            'user' => $userId,
            'q' => $search ?? null,
        ]);
    ?>

    <div class="space-y-5" x-data="auditOrders()">

        <div class="flex gap-6 border-b border-black/10 dark:border-white/10">
            <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $tabLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('audit.index', ['tab' => $key] + $keep)); ?>"
                   class="pb-2 -mb-px text-sm font-medium border-b-2 <?php echo e($tab === $key ? 'border-woku-red text-woku-red' : 'border-transparent text-woku-muted hover:text-woku-ink dark:hover:text-white'); ?>">
                    <?php echo e($tabLabel); ?>

                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <?php if($dateRangeError): ?>
            <div class="flex items-start gap-3 text-sm text-woku-red bg-red-50 dark:bg-red-500/10 rounded-lg px-4 py-3 border border-red-200 dark:border-red-500/20">
                <svg viewBox="0 0 24 24" class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>
                </svg>
                <span><?php echo e($dateRangeError); ?></span>
            </div>
        <?php endif; ?>

        <?php if($tab === 'orders'): ?>

            
            <div class="<?php echo e($card); ?> flex flex-wrap items-end gap-3 px-5 py-4">

                <div class="shrink-0">
                    <label class="<?php echo e($label); ?>">Date</label>
                    <input type="date" x-model="date" @change="refetch()" class="<?php echo e($input); ?>">
                </div>

                <div class="min-w-[16rem] flex-1">
                    <label class="<?php echo e($label); ?>">Order No.</label>
                    <div class="relative">
                        <svg viewBox="0 0 24 24"
                             class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-woku-muted pointer-events-none"
                             fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input type="text" x-model="search" @input.debounce.400ms="refetch()"
                               placeholder="Search within this date"
                               autocomplete="off" spellcheck="false"
                               class="<?php echo e($input); ?> pl-9">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Orders</p>
                        <p class="text-lg font-semibold tabular-nums text-right"><?php echo e(number_format($totalOrders)); ?></p>
                    </div>
                </div>
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Net Sales</p>
                        <p class="text-lg font-semibold tabular-nums text-right">₱<?php echo e(number_format($totalSales, 2)); ?></p>
                    </div>
                </div>
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Voided</p>
                        <p class="text-lg font-semibold tabular-nums text-right"><?php echo e(number_format($voided)); ?></p>
                    </div>
                </div>
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Voided Amount</p>
                        <p class="text-lg font-semibold tabular-nums text-right">₱<?php echo e(number_format($voidedSales, 2)); ?></p>
                    </div>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="<?php echo e($thead); ?>">
                            <th class="px-4 py-3 font-medium">Order No.</th>
                            <th class="px-4 py-3 font-medium">Date &amp; Time</th>
                            <th class="px-4 py-3 font-medium text-right">Items</th>
                            <th class="px-4 py-3 font-medium">Payment</th>
                            <th class="px-4 py-3 font-medium text-right">Total</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <?php echo $__env->make('audit._order_rows', ['rows' => $rows, 'search' => $search], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </table>
            </div>

            <div class="mt-4" id="audit-orders-pagination">
                <?php echo e($rows->links()); ?>

            </div>

        <?php elseif($tab === 'voids'): ?>

            
            <form method="GET" action="<?php echo e(route('audit.index')); ?>"
                  x-data="{ from: '<?php echo e($formFrom); ?>', to: '<?php echo e($formTo); ?>' }"
                  class="<?php echo e($card); ?> flex flex-wrap items-end gap-3 px-5 py-4">
                <input type="hidden" name="tab" value="voids">

                <div class="min-w-[9rem] shrink-0">
                    <label class="<?php echo e($label); ?>">From</label>
                    <input type="date" name="from" x-model="from" :max="to || null" class="<?php echo e($input); ?>">
                </div>
                <div class="min-w-[9rem] shrink-0">
                    <label class="<?php echo e($label); ?>">To</label>
                    <input type="date" name="to" x-model="to" :min="from || null" class="<?php echo e($input); ?>">
                </div>
                <div class="min-w-[10rem] shrink-0">
                    <label class="<?php echo e($label); ?>">Cashier</label>
                    <select name="user" class="<?php echo e($select); ?>">
                        <option value="" class="<?php echo e($option); ?>">All Staff</option>
                        <?php $__currentLoopData = $staff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $person): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($person->user_id); ?>" class="<?php echo e($option); ?>" <?php echo e($userId === $person->user_id ? 'selected' : ''); ?>><?php echo e($person->name); ?> (<?php echo e($roleLabels[$person->role] ?? $person->role); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <button type="submit" class="<?php echo e($primary); ?> shrink-0">Apply</button>
            </form>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Voids</p>
                        <p class="text-lg font-semibold tabular-nums text-right"><?php echo e(number_format($voids->total())); ?></p>
                    </div>
                </div>
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Voided Amount</p>
                        <p class="text-lg font-semibold tabular-nums text-right">₱<?php echo e(number_format($voids->sum('total'), 2)); ?></p>
                    </div>
                </div>
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Cups Voided</p>
                        <p class="text-lg font-semibold tabular-nums text-right">
                            <?php echo e(number_format($voids->sum(fn ($o) => $o->items->sum('quantity')))); ?>

                        </p>
                    </div>
                </div>
            </div>

            <div class="<?php echo e($card); ?> overflow-hidden">
                <div class="px-5 py-3 border-b border-black/10 dark:border-white/10 bg-woku-band dark:bg-woku-band-dark">
                    <p class="text-xs font-medium text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Voided Orders</p>
                </div>

                <?php $__empty_1 = true; $__currentLoopData = $voids; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $log = $voidLogs->get($order->order_number);
                        $description = $log?->description ?? 'No audit entry found.';
                        $approvedBy  = $log?->user?->name ?? '—';
                        $approvedAt  = $log?->created_at?->format('M j, g:i A') ?? '—';
                    ?>

                    <div class="border-b border-black/5 dark:border-white/5 last:border-0 p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
                            <div class="min-w-0">
                                <p class="font-medium">
                                    #<?php echo e($order->order_number); ?>

                                    <span class="ml-1.5 woku-badge-danger">Voided</span>
                                </p>
                                <p class="text-xs text-woku-muted mt-0.5">
                                    Rung up <?php echo e($order->created_at->format('M j, g:i A')); ?> by <?php echo e($order->cashier->name ?? '—'); ?>

                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="font-semibold tabular-nums">₱<?php echo e(number_format($order->total, 2)); ?></p>
                                <p class="text-xs text-woku-muted"><?php echo e($methods[$order->payment_method] ?? $order->payment_method); ?></p>
                            </div>
                        </div>

                        <div class="rounded-lg bg-woku-bg dark:bg-white/5 px-4 py-3 mb-3">
                            <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide mb-1.5">Items</p>
                            <ul class="text-sm space-y-1">
                                <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li class="flex justify-between gap-3">
                                        <span>
                                            <?php echo e($item->quantity); ?> &times; <?php echo e($item->menuItem?->menu_name ?? '—'); ?>

                                            <?php if($item->toppings->isNotEmpty()): ?>
                                                <span class="text-xs text-woku-muted">
                                                    — <?php $__currentLoopData = $item->toppings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo e($t->topping_name); ?><?php if(!$loop->last): ?>, <?php endif; ?> <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="tabular-nums text-woku-muted">₱<?php echo e(number_format($item->line_total, 2)); ?></span>
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        </div>

                        <div class="text-xs text-woku-muted">
                            <p class="mb-1"><?php echo e($description); ?></p>
                            <p>
                                Approved by <span class="text-woku-ink dark:text-white font-medium"><?php echo e($approvedBy); ?></span>
                                <?php if($approvedAt !== '—'): ?>
                                    · <?php echo e($approvedAt); ?>

                                <?php endif; ?>
                            </p>
                        </div>

                        <div class="mt-3 text-right">
                            <a href="<?php echo e(route('receipts.show', $order)); ?>" class="woku-btn-neutral">View Voided Receipt &rarr;</a>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="px-5 py-12 text-center text-woku-muted">
                        No voided orders in this period.
                    </div>
                <?php endif; ?>
            </div>

            <div><?php echo e($voids->links()); ?></div>

        <?php else: ?>

            
            <form method="GET" action="<?php echo e(route('audit.index')); ?>"
                  x-data="{ from: '<?php echo e($formFrom); ?>', to: '<?php echo e($formTo); ?>' }"
                  class="<?php echo e($card); ?> flex flex-wrap items-end gap-3 px-5 py-4">
                <input type="hidden" name="tab" value="<?php echo e($tab); ?>">

                <div class="min-w-[9rem] shrink-0">
                    <label class="<?php echo e($label); ?>">From</label>
                    <input type="date" name="from" x-model="from" :max="to || null" class="<?php echo e($input); ?>">
                </div>
                <div class="min-w-[9rem] shrink-0">
                    <label class="<?php echo e($label); ?>">To</label>
                    <input type="date" name="to" x-model="to" :min="from || null" class="<?php echo e($input); ?>">
                </div>
                <div class="min-w-[10rem] shrink-0">
                    <label class="<?php echo e($label); ?>"><?php echo e($tab === 'activity' ? 'Person' : 'Cashier'); ?></label>
                    <select name="user" class="<?php echo e($select); ?>">
                        <option value="" class="<?php echo e($option); ?>">All Staff</option>
                        <?php $__currentLoopData = $staff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $person): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($person->user_id); ?>" class="<?php echo e($option); ?>" <?php echo e($userId === $person->user_id ? 'selected' : ''); ?>><?php echo e($person->name); ?> (<?php echo e($roleLabels[$person->role] ?? $person->role); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <?php if($tab === 'activity'): ?>
                    <div class="min-w-[10rem] shrink-0">
                        <label class="<?php echo e($label); ?>">Type</label>
                        <select name="type" class="<?php echo e($select); ?>">
                            <option value="" class="<?php echo e($option); ?>">All Actions</option>
                            <?php $__currentLoopData = \App\Models\AuditLog::TYPES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prefix => $typeLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($prefix); ?>" class="<?php echo e($option); ?>" <?php echo e($type === $prefix ? 'selected' : ''); ?>><?php echo e($typeLabel); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                <?php endif; ?>
                <button type="submit" class="<?php echo e($primary); ?> shrink-0">Apply</button>
            </form>

            <div class="<?php echo e($card); ?> overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="<?php echo e($thead); ?>">
                            <th class="px-4 py-3 font-medium">When</th>
                            <th class="px-4 py-3 font-medium">Person</th>
                            <th class="px-4 py-3 font-medium"><?php echo e($tab === 'logins' ? 'Event' : 'Action'); ?></th>
                            <?php if($tab === 'activity'): ?>
                                <th class="px-4 py-3 font-medium">Details</th>
                            <?php endif; ?>
                            <th class="px-4 py-3 font-medium">Device</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $entry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                                <td class="px-4 py-3 text-woku-muted whitespace-nowrap"><?php echo e($entry->created_at->format('M j, g:i:s A')); ?></td>
                                <td class="px-4 py-3">
                                    <span class="font-medium"><?php echo e($entry->user->name ?? 'Unknown'); ?></span>
                                    <span class="text-xs text-woku-muted"><?php echo e($roleLabels[$entry->user->role ?? ''] ?? ''); ?></span>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if($entry->action === 'auth.login'): ?>
                                        <span class="woku-badge-ok">Logged in</span>
                                    <?php elseif($entry->action === 'auth.logout'): ?>
                                        <span class="woku-badge-neutral">Logged out</span>
                                    <?php else: ?>
                                        <?php echo e($entry->label()); ?>

                                    <?php endif; ?>
                                </td>
                                <?php if($tab === 'activity'): ?>
                                    <td class="px-4 py-3 text-woku-muted"><?php echo e($entry->description); ?></td>
                                <?php endif; ?>
                                <td class="px-4 py-3 text-xs text-woku-muted"><?php echo e($entry->ip_address ?? '—'); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="<?php echo e($tab === 'activity' ? 5 : 4); ?>" class="px-4 py-8 text-center text-woku-muted">Nothing recorded in this period.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div><?php echo e($rows->links()); ?></div>

            <?php if($tab === 'logins'): ?>
                <p class="text-xs text-woku-muted">A logout is recorded when someone signs out or is deactivated. A session that simply times out isn't recorded.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('auditOrders', () => ({
                date: <?php echo json_encode($formDate, 15, 512) ?>,
                search: <?php echo json_encode($search, 15, 512) ?>,
                inflight: null,

                async refetch() {
                    // Cancel any in-flight request so a slow older response
                    // doesn't clobber a newer one.
                    if (this.inflight) this.inflight.abort();
                    this.inflight = new AbortController();

                    const params = new URLSearchParams();
                    if (this.date) params.set('date', this.date);
                    if (this.search) params.set('q', this.search);

                    try {
                        const res = await fetch(<?php echo json_encode(route('audit.orders.search'), 15, 512) ?> + '?' + params.toString(), {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            signal: this.inflight.signal,
                        });
                        if (! res.ok) return;
                        const data = await res.json();

                        // Swap the tbody and pagination wholesale.
                        const tbody = document.getElementById('audit-orders-rows');
                        const pager = document.getElementById('audit-orders-pagination');
                        if (tbody) tbody.outerHTML = data.rows;
                        if (pager) pager.innerHTML = data.pagination;

                        // Keep the URL shareable/bookmarkable.
                        const url = new URL(window.location);
                        if (this.search) url.searchParams.set('q', this.search);
                        else url.searchParams.delete('q');
                        if (this.date) url.searchParams.set('date', this.date);
                        window.history.replaceState({}, '', url);
                    } catch (e) {
                        if (e.name !== 'AbortError') console.error(e);
                    }
                },
            }));
        });
    </script>

    <?php echo $__env->make('partials.void-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?><?php /**PATH C:\Users\Admin\wokupos\resources\views/audit/index.blade.php ENDPATH**/ ?>