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
     <?php $__env->slot('header', null, []); ?> Receipts <?php $__env->endSlot(); ?>

    <?php
        $isCashier = auth()->user()->isCashier();
        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-woku-surface dark:bg-woku-surface-dark rounded-2xl border border-woku-border dark:border-woku-border-dark';
        $primary = 'inline-flex h-10 shrink-0 items-center gap-1.5 whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-white transition';
    ?>

    <div x-data="receiptsApp({
            initialSearch: <?php echo \Illuminate\Support\Js::from($search ?? '')->toHtml() ?>,
            initialDate: <?php echo \Illuminate\Support\Js::from($date)->toHtml() ?>,
            searchUrl: <?php echo \Illuminate\Support\Js::from(route('receipts.search'))->toHtml() ?>,
            printUrl: <?php echo \Illuminate\Support\Js::from(route('receipts.print'))->toHtml() ?>,
        })"
         x-init="init()">

        
        <div class="<?php echo e($card); ?> p-4 mb-5 flex flex-wrap items-end gap-3">
    <div>
        <label class="<?php echo e($label); ?>">Date</label>
        <input type="date" x-model="date" class="<?php echo e($input); ?>"
               @change="fetchRows()">
    </div>

    <div>
        <label class="<?php echo e($label); ?>">Order No.</label>
        <div class="relative">
            <svg viewBox="0 0 24 24"
                 class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-woku-muted pointer-events-none"
                 fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>
            </svg>
            <input type="text" x-model="search"
                   placeholder="Search within this date"
                   autocomplete="off" spellcheck="false"
                   class="<?php echo e($input); ?> pl-9"
                   @input.debounce.400ms="fetchRows()">
        </div>
    </div>

        <a :href="printUrlForCurrentFilters()" class="<?php echo e($primary); ?>">
            <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                <path d="M6 14h12v8H6z"/>
            </svg>
            Print Receipts
        </a>
    </div>

        <div class="<?php echo e($card); ?> overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                        <th class="px-4 py-3 font-medium">Order No.</th>
                        <th class="px-4 py-3 font-medium">Date &amp; Time</th>
                        <?php if (! ($isCashier)): ?>
                            <th class="px-4 py-3 font-medium">Cashier</th>
                        <?php endif; ?>
                        <th class="px-4 py-3 font-medium text-right">Cups</th>
                        <th class="px-4 py-3 font-medium">Payment</th>
                        <th class="px-4 py-3 font-medium text-right">Total</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <?php echo $__env->make('receipts._rows', ['orders' => $orders, 'search' => $search], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </table>
        </div>

        <div class="mt-4" id="receipts-pagination">
            <?php echo e($orders->links()); ?>

        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('receiptsApp', ({ initialSearch, initialDate, searchUrl, printUrl }) => ({
                search: initialSearch,
                date: initialDate,
                searchUrl,
                printUrl,
                inflight: null,

                init() {},

                printUrlForCurrentFilters() {
                    const params = new URLSearchParams();
                    if (this.date) params.set('date', this.date);
                    if (this.search) params.set('q', this.search);
                    return params.toString() ? this.printUrl + '?' + params.toString() : this.printUrl;
                },

                async fetchRows() {
                    // Cancel any in-flight request so a slow older response
                    // doesn't clobber a newer one.
                    if (this.inflight) this.inflight.abort();
                    this.inflight = new AbortController();

                    const params = new URLSearchParams();
                    if (this.date) params.set('date', this.date);
                    if (this.search) params.set('q', this.search);

                    try {
                        const res = await fetch(this.searchUrl + '?' + params.toString(), {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            signal: this.inflight.signal,
                        });
                        if (!res.ok) return;
                        const data = await res.json();

                        // Swap the tbody and pagination wholesale.
                        const tbody = document.getElementById('receipts-rows');
                        const pager = document.getElementById('receipts-pagination');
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
<?php endif; ?>
<?php /**PATH C:\Users\Christine\OneDrive\Desktop\WOKU\woku-pos\resources\views/receipts/index.blade.php ENDPATH**/ ?>