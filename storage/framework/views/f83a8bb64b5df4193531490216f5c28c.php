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

        // Disposal dropdown payload: id, name, unit, on-hand.
        $disposalForJs = $disposalCandidates->map(fn ($i) => [
            'id' => $i->ingredient_id,
            'name' => $i->ingredient_name,
            'category' => $i->category,
            'unit' => $i->unit,
            'stock_unit' => $i->stock_unit,
            'current_stock' => (float) $i->current_stock,
        ])->values();

        $disposalReasons = [
            'waste' => 'Waste',
            'spill' => 'Spill',
            'expired' => 'Expired',
            'other' => 'Other',
        ];

        $disposalReceipt = session('disposal_receipt');
        $disposalHadErrors = session('disposal_modal_open', false);
    ?>

    <div x-data="stockCountApp()">

        
        <?php if(session('status') && ! $disposalReceipt): ?>
            <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
                <?php echo e(session('status')); ?>

            </div>
        <?php endif; ?>

        <?php if($errors->any() && ! $disposalHadErrors): ?>
            <div class="mb-4 text-sm rounded-lg border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20 px-4 py-2.5">
                <?php echo e($errors->first()); ?>

            </div>
        <?php endif; ?>

        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">

            
            <div class="min-w-0">
                <form method="POST" action="<?php echo e(route('stock-count.store')); ?>" @submit="confirmSubmit($event)">
                    <?php echo csrf_field(); ?>

                    
                    <div class="sticky top-0 z-30 pb-4 mb-4
                                bg-woku-bg dark:bg-woku-bg-dark
                                border-b-2 border-black/10 dark:border-white/15">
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

                    
                    <div class="sticky bottom-0 z-20 py-4 mt-4
                                bg-woku-bg dark:bg-woku-bg-dark
                                border-t-2 border-black/25 dark:border-white/30">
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

            
            <div class="min-w-0">
                <div class="<?php echo e($card); ?> overflow-hidden">
                    <div class="px-4 py-3 border-b border-black/5 dark:border-white/5">
                        <span class="text-sm font-medium">Record a Disposal</span>
                    </div>

                    
                    <?php if($disposalReceipt): ?>
                        <div class="px-4 sm:px-5 pt-4 sm:pt-5"
                             x-data="{ shown: false }"
                             x-init="requestAnimationFrame(() => shown = true)"
                             x-show="shown"
                             x-transition.opacity.duration.300ms>
                            <div class="rounded-lg border border-emerald-200 dark:border-emerald-500/20 bg-emerald-50 dark:bg-emerald-500/10 px-3 py-3">
                                <div class="flex items-start gap-3">
                                    <div class="w-5 h-5 shrink-0 rounded-full bg-emerald-200 dark:bg-emerald-500/25 text-emerald-800 dark:text-emerald-200 flex items-center justify-center mt-0.5">
                                        <svg viewBox="0 0 24 24" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M5 12.5l4.5 4.5L19 7"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium text-emerald-900 dark:text-emerald-200 mb-1">Disposal Recorded</p>

                                        <p class="text-sm leading-relaxed">
                                            <span class="font-medium text-woku-ink dark:text-white"><?php echo e($disposalReceipt['ingredient_name']); ?></span>
                                            <span class="text-emerald-800 dark:text-emerald-300 tabular-nums mx-1.5">&minus;<?php echo e(rtrim(rtrim(number_format($disposalReceipt['quantity'], 2), '0'), '.')); ?> <?php echo e($disposalReceipt['unit']); ?></span>
                                            <span class="text-emerald-700 dark:text-emerald-400/80 tabular-nums">&middot; <?php echo e(rtrim(rtrim(number_format($disposalReceipt['remaining'], 2), '0'), '.')); ?> <?php echo e($disposalReceipt['unit']); ?> remaining</span>
                                        </p>

                                        <p class="text-xs text-emerald-700 dark:text-emerald-400/80 mt-1">
                                            <?php echo e($disposalReceipt['reason_label']); ?> &middot; <?php echo e($disposalReceipt['at']); ?> &middot; <?php echo e($disposalReceipt['by']); ?>

                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?php echo e(route('stock-count.dispose')); ?>"
                          x-data="disposalForm()" class="p-4 sm:p-5">
                        <?php echo csrf_field(); ?>

                        <?php if($errors->has('quantity') || $errors->has('ingredient_id') || $errors->has('reason')): ?>
                            <div class="mb-3 text-sm rounded-lg border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20 px-3 py-2">
                                <?php echo e($errors->first()); ?>

                            </div>
                        <?php endif; ?>

                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5">Ingredient</label>
                                <select name="ingredient_id" x-model="ingredientId" required class="<?php echo e($input); ?>">
                                    <option value="">Select ingredient&hellip;</option>
                                    <?php $__currentLoopData = $disposalCandidates->groupBy('category'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat => $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <optgroup label="<?php echo e($categoryLabels[$cat] ?? $cat); ?>">
                                            <?php $__currentLoopData = $group; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($i->ingredient_id); ?>">
                                                    <?php echo e($i->ingredient_name); ?> — <?php echo e(rtrim(rtrim(number_format((float) $i->current_stock, 2), '0'), '.')); ?> <?php echo e($i->unit); ?> on hand
                                                </option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </optgroup>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>

                            <div class="flex flex-wrap items-end gap-3">
                                <div class="w-32 shrink-0">
                                    <label class="block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5">
                                        Quantity
                                        <span class="normal-case" x-show="selected" x-cloak>
                                            (<span x-text="selected ? selected.unit : ''"></span>)
                                        </span>
                                    </label>
                                    <input type="text" inputmode="decimal" name="quantity" x-model="quantity" required
                                           class="<?php echo e($input); ?> tabular-nums text-right">
                                </div>

                                <div class="w-40 shrink-0">
                                    <label class="block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5">Reason</label>
                                    <select name="reason" x-model="reason" required class="<?php echo e($input); ?>">
                                        <?php $__currentLoopData = $disposalReasons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($key); ?>"><?php echo e($label); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-woku-muted tracking-wide mb-1.5">
                                    Notes <span class="normal-case">(optional)</span>
                                </label>
                                <input type="text" name="notes" maxlength="255" class="<?php echo e($input); ?>">
                            </div>

                            <div class="pt-1">
                                <button type="submit"
                                        class="w-full h-9 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">
                                    Record Disposal
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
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

            Alpine.data('disposalForm', () => ({
                candidates: <?php echo json_encode($disposalForJs, 15, 512) ?>,
                ingredientId: <?php echo json_encode(old('ingredient_id', ''), 512) ?>,
                quantity: <?php echo json_encode(old('quantity', ''), 512) ?>,
                reason: <?php echo json_encode(old('reason', 'waste'), 512) ?>,

                get selected() {
                    return this.candidates.find(c => c.id == this.ingredientId) ?? null;
                },

                get quantityOver() {
                    if (! this.selected) return false;
                    return Number(this.quantity) > Number(this.selected.current_stock);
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