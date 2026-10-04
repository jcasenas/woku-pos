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
     <?php $__env->slot('header', null, []); ?> Stock Count <?php $__env->endSlot(); ?>

    <?php
        $input = 'w-full h-9 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';

        $categoryLabels = [
            'raw' => 'Raw',
            'condiments' => 'Condiments',
            'beverages' => 'Beverages',
            'disposables' => 'Disposables',
        ];

        $totalCount = $ingredients->count();

        $ingredientSearch = $ingredients->map(fn ($i) => [
            'id' => $i->ingredient_id,
            'name' => strtolower($i->ingredient_name),
            'category' => $i->category,
        ])->values();
    ?>

    <div x-data="stockCountApp()" class="-mx-6 -mt-6">

        <div class="sticky top-0 z-30 px-6 pt-6 pb-4
                    bg-woku-bg dark:bg-woku-bg-dark
                    border-b-2 border-black/10 dark:border-white/15
                    shadow-[0_4px_12px_rgba(0,0,0,0.06)] dark:shadow-[0_4px_12px_rgba(0,0,0,0.4)]">
            <div class="flex items-center justify-between gap-3 mb-2">
                <p class="text-sm font-medium">Filter Ingredients</p>
                <div class="text-sm text-woku-muted whitespace-nowrap">
                    <span class="font-semibold text-woku-ink dark:text-white" x-text="countedCount"></span>
                    of <?php echo e($totalCount); ?> counted
                </div>
            </div>

            <div class="relative">
                <svg viewBox="0 0 24 24" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-woku-muted pointer-events-none"
                     fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>
                </svg>
                <input type="text" x-model="query" placeholder="Filter ingredients&hellip;"
                       autocomplete="off" autocorrect="off" spellcheck="false"
                       class="<?php echo e($input); ?> pl-9">
            </div>

            <div class="h-1 rounded-full bg-black/5 dark:bg-white/10 overflow-hidden mt-3">
                <div class="h-full bg-woku-red transition-all"
                     :style="'width: ' + (countedCount / <?php echo e($totalCount); ?> * 100) + '%'"></div>
            </div>
        </div>

                        <div class="px-6 pt-6 pb-40">

            <?php if(session('status')): ?>
                <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
                    <?php echo e(session('status')); ?>

                </div>
            <?php endif; ?>

            <?php if($errors->any()): ?>
                <div class="mb-4 text-sm rounded-lg border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20 px-4 py-2.5">
                    <?php echo e($errors->first()); ?>

                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(route('stock-count.store')); ?>" @submit="confirmSubmit($event)">
                <?php echo csrf_field(); ?>

                <?php $__currentLoopData = $categoryLabels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $categoryKey => $categoryLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $group = $grouped[$categoryKey] ?? collect();
                        $sectionTotal = $group->count();
                    ?>
                    <?php if($group->isEmpty()) continue; ?>

                    <div class="<?php echo e($card); ?> mb-3 overflow-hidden relative z-0"
                         x-show="sectionHasMatches('<?php echo e($categoryKey); ?>')"
                         x-data="{ open: false }"
                         :class="open ? 'ring-1 ring-black/5 dark:ring-white/5' : ''">

                        <button type="button" @click="open = !open"
                                class="w-full px-4 py-3 flex items-center justify-between gap-3 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <svg viewBox="0 0 24 24"
                                     class="w-4 h-4 shrink-0 text-woku-muted transition-transform"
                                     :class="open ? 'rotate-90' : ''"
                                     fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 6l6 6-6 6"/>
                                </svg>
                                <span class="text-sm font-medium"><?php echo e($categoryLabel); ?></span>
                                <span class="text-xs text-woku-muted truncate"
                                      x-text="sectionCount('<?php echo e($categoryKey); ?>') + ' of <?php echo e($sectionTotal); ?>'"></span>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <div class="w-24 h-1 rounded-full bg-black/5 dark:bg-white/10 overflow-hidden hidden sm:block">
                                    <div class="h-full transition-all"
                                         :class="sectionCount('<?php echo e($categoryKey); ?>') === <?php echo e($sectionTotal); ?> ? 'bg-emerald-500' : 'bg-woku-red'"
                                         :style="'width: ' + (sectionCount('<?php echo e($categoryKey); ?>') / <?php echo e($sectionTotal); ?> * 100) + '%'"></div>
                                </div>
                                <span class="text-xs font-medium tabular-nums w-8 text-right"
                                      :class="sectionCount('<?php echo e($categoryKey); ?>') === <?php echo e($sectionTotal); ?> ? 'text-emerald-600' : 'text-woku-muted'"
                                      x-text="sectionCount('<?php echo e($categoryKey); ?>') + '/<?php echo e($sectionTotal); ?>'"></span>
                            </div>
                        </button>

                        <div x-show="open || query !== ''" x-collapse class="border-t border-black/5 dark:border-white/5">
                            <div class="divide-y divide-black/5 dark:divide-white/5">
                                <?php $__currentLoopData = $group; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ingredient): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="px-4 py-2 grid grid-cols-12 gap-2 items-center"
                                         x-show="matchesFilter('<?php echo e(strtolower($ingredient->ingredient_name)); ?>')"
                                         data-category="<?php echo e($categoryKey); ?>"
                                         data-id="<?php echo e($ingredient->ingredient_id); ?>">

                                        <div class="col-span-7 min-w-0">
                                            <p class="text-sm font-medium leading-tight truncate"><?php echo e($ingredient->ingredient_name); ?></p>
                                            <p class="text-xs text-woku-muted leading-tight">in <?php echo e($ingredient->countUnit()); ?></p>
                                        </div>

                                        <div class="col-span-4">
                                            <label class="sr-only" for="count-<?php echo e($ingredient->ingredient_id); ?>">Counted quantity</label>
                                            <input
                                                id="count-<?php echo e($ingredient->ingredient_id); ?>"
                                                type="text"
                                                inputmode="decimal"
                                                placeholder="—"
                                                name="counts[<?php echo e($ingredient->ingredient_id); ?>]"
                                                x-model="counts[<?php echo e($ingredient->ingredient_id); ?>]"
                                                @keydown="blockNonNumeric($event)"
                                                @paste="sanitizePaste($event)"
                                                @input="sanitizeInput($event, <?php echo e($ingredient->ingredient_id); ?>)"
                                                class="<?php echo e($input); ?> tabular-nums text-right pr-2"
                                            >
                                        </div>

                                        <div class="col-span-1 flex items-center justify-end gap-1">
                                            <button type="button"
                                                    @click="toggleRemark(<?php echo e($ingredient->ingredient_id); ?>)"
                                                    class="w-6 h-6 flex items-center justify-center rounded text-woku-muted dark:text-white/70 hover:text-woku-red"
                                                    :class="remarksOpen[<?php echo e($ingredient->ingredient_id); ?>] || remarks[<?php echo e($ingredient->ingredient_id); ?>] ? 'text-woku-red' : ''"
                                                    title="Add note">
                                                <svg viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                                </svg>
                                            </button>
                                            <button type="button"
                                                    @click="counts[<?php echo e($ingredient->ingredient_id); ?>] = ''"
                                                    x-show="counts[<?php echo e($ingredient->ingredient_id); ?>] !== '' && counts[<?php echo e($ingredient->ingredient_id); ?>] !== null"
                                                    class="w-6 h-6 flex items-center justify-center rounded text-woku-muted dark:text-white/70 hover:text-woku-red"
                                                    title="Clear count">
                                                <svg viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                                    <path d="M6 6l12 12M18 6L6 18"/>
                                                </svg>
                                            </button>
                                        </div>

                                        <div class="col-span-12 -mt-1"
                                             x-show="remarksOpen[<?php echo e($ingredient->ingredient_id); ?>] || remarks[<?php echo e($ingredient->ingredient_id); ?>]"
                                             x-transition>
                                            <input
                                                type="text"
                                                maxlength="255"
                                                placeholder="Note (optional)"
                                                name="remarks[<?php echo e($ingredient->ingredient_id); ?>]"
                                                x-model="remarks[<?php echo e($ingredient->ingredient_id); ?>]"
                                                class="<?php echo e($input); ?> text-xs"
                                            >
                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <div x-show="visibleCount === 0" class="<?php echo e($card); ?> p-8 text-center text-woku-muted">
                    No ingredients match "<span x-text="query" class="font-medium text-woku-ink dark:text-white"></span>".
                </div>

                <div class="sticky bottom-0 z-20 -mx-6 px-6 py-4 mt-4
                            bg-woku-bg dark:bg-woku-bg-dark
                            border-t-2 border-black/25 dark:border-white/30
                            shadow-[0_-4px_12px_rgba(0,0,0,0.06)] dark:shadow-[0_-4px_12px_rgba(0,0,0,0.4)]">
                    <div class="flex items-center justify-between gap-4">
                        <p class="text-sm text-woku-muted">
                            <span class="font-semibold text-woku-ink dark:text-white" x-text="countedCount"></span>
                            of <?php echo e($totalCount); ?> counted
                            <span x-show="countedCount < <?php echo e($totalCount); ?>" class="text-woku-muted">
                                &middot; <span x-text="<?php echo e($totalCount); ?> - countedCount"></span> skipped
                            </span>
                        </p>
                        <div class="flex items-center gap-2">
                            <a href="<?php echo e(route('stock-count.create')); ?>"
                               class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">
                                Reset
                            </a>
                            <button type="submit"
                                    :disabled="countedCount === 0"
                                    class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition disabled:opacity-40 disabled:cursor-not-allowed">
                                Submit Count
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('stockCountApp', () => ({
                counts: {},
                remarks: {},
                remarksOpen: {},
                query: '',

                catalog: <?php echo json_encode($ingredientSearch, 15, 512) ?>,

                get countedCount() {
                    return Object.values(this.counts).filter(v => v !== '' && v !== null && v !== undefined).length;
                },

                get visibleCount() {
                    return this.query === ''
                        ? this.catalog.length
                        : this.catalog.filter(i => i.name.includes(this.query.toLowerCase())).length;
                },

                matchesFilter(name) {
                    if (this.query === '') return true;
                    return name.includes(this.query.toLowerCase());
                },

                sectionHasMatches(category) {
                    if (this.query === '') return true;
                    return this.catalog.some(i =>
                        i.category === category && i.name.includes(this.query.toLowerCase())
                    );
                },

                sectionCount(category) {
                    const ids = this.catalog
                        .filter(i => i.category === category)
                        .map(i => i.id);
                    return ids.filter(id => this.counts[id] !== '' && this.counts[id] !== null && this.counts[id] !== undefined).length;
                },

                toggleRemark(id) {
                    this.remarksOpen[id] = !this.remarksOpen[id];
                },

                blockNonNumeric(event) {
                    const allowed = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End'];
                    if (allowed.includes(event.key)) return;
                    if ((event.ctrlKey || event.metaKey) && ['a', 'c', 'v', 'x'].includes(event.key.toLowerCase())) return;

                    if (event.key === '.') {
                        if (event.target.value.includes('.')) {
                            event.preventDefault();
                        }
                        return;
                    }

                    if (!/^[0-9]$/.test(event.key)) {
                        event.preventDefault();
                    }
                },

                sanitizePaste(event) {
                    event.preventDefault();
                    const text = (event.clipboardData || window.clipboardData).getData('text');
                    let clean = text.replace(/[^0-9.]/g, '');
                    const parts = clean.split('.');
                    if (parts.length > 2) {
                        clean = parts[0] + '.' + parts.slice(1).join('');
                    }
                    document.execCommand('insertText', false, clean);
                },

                sanitizeInput(event, id) {
                    const v = String(this.counts[id] ?? '');
                    let clean = v.replace(/[^0-9.]/g, '');
                    const parts = clean.split('.');
                    if (parts.length > 2) {
                        clean = parts[0] + '.' + parts.slice(1).join('');
                    }
                    if (clean !== v) {
                        this.counts[id] = clean;
                    }
                },

                confirmSubmit(event) {
                    const counted = this.countedCount;
                    const total = this.catalog.length;

                    if (counted === 0) {
                        event.preventDefault();
                        return;
                    }

                    const message = counted < total
                        ? `Submit ${counted} of ${total} counts? ${total - counted} ingredients will be skipped.`
                        : `Submit all ${counted} counts?`;

                    if (!confirm(message)) {
                        event.preventDefault();
                    }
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
<?php endif; ?><?php /**PATH C:\Users\Admin\wokupos\resources\views/stock-count/create.blade.php ENDPATH**/ ?>