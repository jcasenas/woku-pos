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
     <?php $__env->slot('header', null, []); ?> Restock <?php $__env->endSlot(); ?>

    <?php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');

        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark '
                . 'text-woku-ink dark:text-white text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-surface-dark dark:text-white';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';

        $categoryLabels = ['raw' => 'Raw', 'condiments' => 'Condiments', 'disposables' => 'Disposables'];

        // ingredients keyed by id for the Alpine helper
        $ingredientsForJs = $ingredients->mapWithKeys(fn ($i) => [$i->ingredient_id => [
            'id' => $i->ingredient_id,
            'name' => $i->ingredient_name,
            'category' => $i->category,
            'unit' => $i->unit,
            'count_unit' => $i->countUnit(),
            'factor' => $i->countUnitFactor(),
        ]]);
    ?>

    <?php if(session('status')): ?>
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5"><?php echo e(session('status')); ?></div>
    <?php endif; ?>

    <?php if($errors->any()): ?>
        <div class="mb-4 text-sm rounded-lg border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20 px-4 py-2.5"><?php echo e($errors->first()); ?></div>
    <?php endif; ?>

    <div class="mb-5">
        <a href="<?php echo e(route('inventory.index')); ?>" class="text-sm text-woku-muted dark:text-white/70 hover:text-woku-red">&larr; Back to Inventory</a>
    </div>

    <div x-data="restockApp()" class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

        
        <form method="POST" action="<?php echo e(route('inventory.restock.store')); ?>" class="<?php echo e($card); ?> p-5 space-y-4">
            <?php echo csrf_field(); ?>

            <div>
                <label class="<?php echo e($label); ?>">Ingredient</label>
                <select name="ingredient_id" x-model="ingredientId" required class="<?php echo e($select); ?>">
                    <option value="" class="<?php echo e($option); ?>">Select ingredient&hellip;</option>
                    <?php $__currentLoopData = $ingredients->groupBy('category'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat => $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <optgroup label="<?php echo e($categoryLabels[$cat] ?? $cat); ?>" class="<?php echo e($option); ?>">
                            <?php $__currentLoopData = $group; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($i->ingredient_id); ?>" class="<?php echo e($option); ?>">
                                    <?php echo e($i->ingredient_name); ?> &mdash; <?php echo e($fmt($i->current_stock / $i->countUnitFactor())); ?> <?php echo e($i->countUnit()); ?> on hand
                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </optgroup>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>

            <div>
                <label class="<?php echo e($label); ?>" x-text="selected ? 'Quantity (in ' + selected.count_unit + ')' : 'Quantity'"></label>
                <div class="relative">
                    <input type="number" name="quantity_added" x-model="quantity" required
                           step="1" min="1" inputmode="numeric"
                           class="<?php echo e($input); ?> pr-14"
                           @keydown="blockNonInteger($event)"
                           @paste="pasteInteger($event)">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-woku-muted pointer-events-none"
                          x-text="selected ? selected.count_unit : '—'"></span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="<?php echo e($label); ?>" x-text="'Unit Cost (₱ per ' + (selected ? selected.count_unit : 'unit') + ')'"></label>
                    <input type="number" name="unit_cost" x-model.number="unitCost" min="0" step="any" placeholder="0.00" class="<?php echo e($input); ?>">
                </div>
                <div>
                    <label class="<?php echo e($label); ?>">Total Cost</label>
                    <div class="h-10 flex items-center px-3 rounded-lg bg-woku-bg dark:bg-white/5 text-sm font-medium"
                         x-text="'₱' + total.toFixed(2)"></div>
                </div>
            </div>

            <div>
                <label class="<?php echo e($label); ?>">Date Purchased</label>
                <input type="date" name="entry_date" value="<?php echo e(old('entry_date', now()->toDateString())); ?>"
                       max="<?php echo e(now()->toDateString()); ?>" required class="<?php echo e($input); ?>">
            </div>

            <div x-show="selected && selected.category === 'raw'">
                <label class="<?php echo e($label); ?>">Expiry Date (Optional)</label>
                <input type="date" name="expiry_date" value="<?php echo e(old('expiry_date')); ?>" class="<?php echo e($input); ?>">
            </div>

            <div>
                <label class="<?php echo e($label); ?>">Receipt No. (Optional)</label>
                <input type="text" name="receipt_no" value="<?php echo e(old('receipt_no')); ?>" maxlength="50" class="<?php echo e($input); ?>">
            </div>

            <button type="submit"
                    class="w-full h-10 bg-woku-red hover:bg-woku-red-dark text-white font-medium text-sm rounded-lg transition">
                Record Restock
            </button>
        </form>

        
        <div class="lg:col-span-2 <?php echo e($card); ?> p-5">
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-3">Recent Restocks</p>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                            <th class="py-2 pr-4 font-medium">Date</th>
                            <th class="py-2 pr-4 font-medium">Ingredient</th>
                            <th class="py-2 pr-4 font-medium text-right">Added</th>
                            <th class="py-2 pr-4 font-medium text-right">Cost</th>
                            <th class="py-2 font-medium">By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $recent; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                                <td class="py-2 pr-4 text-woku-muted"><?php echo e($r->transaction_date->format('M j')); ?></td>
                                <td class="py-2 pr-4"><?php echo e($r->ingredient?->ingredient_name ?? '—'); ?></td>
                                <td class="py-2 pr-4 text-right">
                                    +<?php echo e($fmt($r->quantity)); ?> <?php echo e($r->unit); ?>

                                    <?php if($r->ingredient && $r->ingredient->stock_unit): ?>
                                        <span class="block text-xs text-woku-muted">
                                            (<?php echo e($fmt($r->quantity / $r->ingredient->countUnitFactor())); ?> <?php echo e($r->ingredient->countUnit()); ?>)
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2 pr-4 text-right text-woku-muted">₱<?php echo e(number_format($r->stockIn?->cost ?? 0, 2)); ?></td>
                                <td class="py-2 text-woku-muted"><?php echo e($r->user?->name ?? '—'); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="5" class="py-6 text-center text-woku-muted">No entries yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('restockApp', () => ({
                ingredients: <?php echo json_encode($ingredientsForJs, 15, 512) ?>,
                ingredientId: <?php echo json_encode(old('ingredient_id', ''), 512) ?>,
                quantity: <?php echo json_encode(old('quantity_added', ''), 512) ?>,
                unitCost: <?php echo json_encode(old('unit_cost', ''), 512) ?>,

                get selected() {
                    return this.ingredients[this.ingredientId] ?? null;
                },
                get total() {
                    return (Number(this.quantity) || 0) * (Number(this.unitCost) || 0);
                },

                blockNonInteger(event) {
                    const allowed = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End'];
                    if (allowed.includes(event.key)) return;
                    if ((event.ctrlKey || event.metaKey) && ['a', 'c', 'v', 'x'].includes(event.key.toLowerCase())) return;
                    if (!/^[0-9]$/.test(event.key)) {
                        event.preventDefault();
                    }
                },

                pasteInteger(event) {
                    event.preventDefault();
                    const text = (event.clipboardData || window.clipboardData).getData('text');
                    const clean = text.replace(/\D/g, '');
                    document.execCommand('insertText', false, clean);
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
<?php endif; ?><?php /**PATH C:\Users\Admin\wokupos\resources\views/inventory/restock.blade.php ENDPATH**/ ?>