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
     <?php $__env->slot('header', null, []); ?> Products <?php $__env->endSlot(); ?>

    <?php
        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark '
                . 'text-woku-ink dark:text-white text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-surface-dark dark:text-white';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';

        // Card outline bumped to match the Report module.
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/[0.08] dark:border-white/5';

        $modal = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/10 shadow-xl '
               . 'w-full max-w-lg p-5 max-h-[90vh] overflow-y-auto';
        $pillOn = 'bg-woku-red text-white';
        $pillOff = 'bg-white dark:bg-woku-surface-dark text-woku-muted border border-black/5 dark:border-white/5';
        $primary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-white transition';

        $categoryLabels = ['woku_fan' => 'Woku Fans', 'fruit_soda' => 'Fruit Sodas', 'canned_drink' => 'Drinks'];
        $tabs = ['' => 'All', 'woku_fan' => 'Woku Fans', 'fruit_soda' => 'Fruit Sodas', 'canned_drink' => 'Drinks', 'toppings' => 'Toppings'];

        $allIngredientsForJs = \App\Models\Ingredient::where('is_active', true)
            ->orderBy('ingredient_name')
            ->get(['ingredient_id', 'ingredient_name', 'unit', 'category'])
            ->map(fn ($i) => ['id' => $i->ingredient_id, 'name' => $i->ingredient_name, 'unit' => $i->unit]);

        $ingredientNames = \App\Models\Ingredient::pluck('ingredient_name', 'ingredient_id');

        $itemsForJs = $menuItems->mapWithKeys(function ($i) use ($menuCapacity) {
            $cap = $menuCapacity[$i->menu_item_id] ?? ['cups' => null, 'limiting' => null, 'unavailable' => false];

            $recipe = $i->ingredients->map(fn ($ing) => [
                'name' => $ing->ingredient_name,
                'unit' => $ing->unit,
                'quantity' => (float) $ing->pivot->estimate_portion,
            ])->values()->all();

            return [$i->menu_item_id => [
                'id' => $i->menu_item_id,
                'name' => $i->menu_name,
                'category' => $i->category,
                'category_label' => $categoryLabels[$i->category] ?? $i->category,
                'base_price' => (float) $i->base_price,
                'has_toppings' => (bool) $i->has_toppings,
                'is_active' => (bool) $i->is_active,
                'recipe' => $recipe,
                'can_make' => $cap['cups'],
                'can_make_limiting' => $cap['limiting'],
                'unavailable' => (bool) ($cap['unavailable'] ?? false),
            ]];
        });

        $modalAgain = old('_modal');
        $priceState = [
            'id' => $modalAgain === 'price' ? (old('price_id') ?: null) : null,
            'name' => $itemsForJs[old('price_id')]['name'] ?? '',
            'base_price' => old('base_price', ''),
        ];
        $addState = [
            'name' => old('menu_name', ''),
            'category' => old('category', 'woku_fan'),
            'base_price' => old('base_price', ''),
            'has_toppings' => (bool) old('has_toppings', false),
            'recipe' => array_values(old('recipe', [['ingredient_id' => '', 'quantity' => '']])),
        ];

        $storeUrl = route('products.store');
        $priceUrl = route('products.price', ['menuItem' => '__ID__']);
    ?>

    <?php echo $__env->make('inventory._tabs', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <?php if(session('status')): ?>
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5"><?php echo e(session('status')); ?></div>
    <?php endif; ?>

    <?php if($errors->any()): ?>
        <div class="mb-4 text-sm rounded-lg px-4 py-2.5 border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20"><?php echo e($errors->first()); ?></div>
    <?php endif; ?>

    <div x-data="productsApp()">

        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div class="flex gap-2 overflow-x-auto pb-1">
                <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $tabLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('products.index', array_filter(['category' => $key]))); ?>"
                       class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition <?php echo e(($filter ?? '') === $key ? $pillOn : $pillOff); ?>">
                        <?php echo e($tabLabel); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <button type="button" @click="openAdd()" class="<?php echo e($primary); ?>">+ Add Product</button>
        </div>

        <?php $__currentLoopData = $menuItems->groupBy('category'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            
            <div class="bg-woku-bg dark:bg-white/[0.04] border-y border-black/[0.06] dark:border-white/5 px-4 py-2 rounded-lg mb-2">
                <p class="text-xs font-semibold text-woku-muted uppercase tracking-wide"><?php echo e($categoryLabels[$category] ?? $category); ?></p>
            </div>

            <div class="<?php echo e($card); ?> overflow-x-auto mb-6">
                <table class="w-full text-sm">
                    <thead>
                        
                        <tr class="text-left text-xs uppercase tracking-wide text-woku-muted bg-woku-band dark:bg-white/[0.06] border-b border-black/[0.08] dark:border-white/5">
                            <th class="px-4 py-3 font-medium">Product</th>
                            <th class="px-4 py-3 font-medium text-right">Price</th>
                            <th class="px-4 py-3 font-medium">Can Make</th>
                            <th class="px-4 py-3 font-medium">On the POS</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $cap = $menuCapacity[$item->menu_item_id] ?? ['cups' => null, 'limiting' => null, 'unavailable' => false];
                                $cups = $cap['cups'];
                                $limiting = $cap['limiting'];
                                $unavailable = $cap['unavailable'] ?? false;
                            ?>
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0 <?php echo e($item->is_active ? '' : 'opacity-60'); ?>">
                                <td class="px-4 py-3 font-medium"><?php echo e($item->menu_name); ?></td>
                                <td class="px-4 py-3 text-right text-woku-muted">₱<?php echo e(number_format($item->base_price, 2)); ?></td>
                                <td class="px-4 py-3">
                                    <?php if($unavailable): ?>
                                        <span class="woku-badge-danger">Ingredient archived</span>
                                    <?php elseif($cups === null): ?>
                                        <span class="text-woku-muted">Not tracked</span>
                                    <?php else: ?>
                                        <span class="font-medium <?php echo e($cups === 0 ? 'text-woku-red' : ($cups <= 5 ? 'text-amber-600' : '')); ?>">
                                            <?php echo e(number_format($cups)); ?> <?php echo e($cups === 1 ? 'cup' : 'cups'); ?>

                                        </span>
                                        <?php if($limiting): ?>
                                            <span class="text-xs text-woku-muted">&middot; limited by <?php echo e($ingredientNames[$limiting] ?? 'an ingredient'); ?></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if($item->is_active): ?>
                                        <span class="woku-badge-ok">Enabled</span>
                                    <?php else: ?>
                                        <span class="woku-badge-neutral">Disabled</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button type="button" @click="openView(<?php echo e($item->menu_item_id); ?>)" class="woku-btn-neutral mr-1.5">View</button>
                                    <button type="button" @click="openPrice(<?php echo e($item->menu_item_id); ?>)" class="woku-btn-neutral mr-1.5">Edit Price</button>
                                    <form method="POST" action="<?php echo e(route('products.toggle', $item)); ?>" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                        <button type="submit" class="<?php echo e($item->is_active ? 'woku-btn-warn' : 'woku-btn-ok'); ?>"><?php echo e($item->is_active ? 'Disable' : 'Enable'); ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <?php if($filter === null || $filter === 'toppings'): ?>
            
            <div class="bg-woku-bg dark:bg-white/[0.04] border-y border-black/[0.06] dark:border-white/5 px-4 py-2 rounded-lg mb-2">
                <p class="text-xs font-semibold text-woku-muted uppercase tracking-wide">Toppings</p>
            </div>

            <div class="<?php echo e($card); ?> overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-woku-muted bg-woku-band dark:bg-white/[0.06] border-b border-black/[0.08] dark:border-white/5">
                            <th class="px-4 py-3 font-medium">Topping</th>
                            <th class="px-4 py-3 font-medium text-right">Price</th>
                            <th class="px-4 py-3 font-medium">Can Serve</th>
                            <th class="px-4 py-3 font-medium">On the POS</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $toppings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $topping): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $cap = $toppingCapacity[$topping->topping_id] ?? ['cups' => null, 'limiting' => null, 'unavailable' => false];
                                $servings = $cap['cups'];
                                $limiting = $cap['limiting'];
                                $unavailable = $cap['unavailable'] ?? false;
                            ?>
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0 <?php echo e($topping->is_active ? '' : 'opacity-60'); ?>">
                                <td class="px-4 py-3 font-medium"><?php echo e($topping->topping_name); ?></td>
                                <td class="px-4 py-3 text-right text-woku-muted">₱<?php echo e(number_format($topping->price, 2)); ?></td>
                                <td class="px-4 py-3">
                                    <?php if($unavailable): ?>
                                        <span class="woku-badge-danger">Ingredient archived</span>
                                    <?php elseif($servings === null): ?>
                                        <span class="text-woku-muted">Not tracked</span>
                                    <?php else: ?>
                                        <span class="font-medium <?php echo e($servings === 0 ? 'text-woku-red' : ($servings <= 5 ? 'text-amber-600' : '')); ?>">
                                            <?php echo e(number_format($servings)); ?> <?php echo e($servings === 1 ? 'serving' : 'servings'); ?>

                                        </span>
                                        <?php if($limiting): ?>
                                            <span class="text-xs text-woku-muted">&middot; limited by <?php echo e($ingredientNames[$limiting] ?? 'an ingredient'); ?></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if($topping->is_active): ?>
                                        <span class="woku-badge-ok">Enabled</span>
                                    <?php else: ?>
                                        <span class="woku-badge-neutral">Disabled</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="<?php echo e(route('products.toppings.toggle', $topping)); ?>" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                        <button type="submit" class="<?php echo e($topping->is_active ? 'woku-btn-warn' : 'woku-btn-ok'); ?>"><?php echo e($topping->is_active ? 'Disable' : 'Enable'); ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        
        <div x-show="viewOpen" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3 sm:p-4"
             @click.self="viewOpen = false" @keydown.escape.window="viewOpen = false">
            <div class="<?php echo e($modal); ?>" style="max-width: 36rem;">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-lg leading-snug" x-text="view.name"></h3>
                        <template x-if="view.unavailable">
                            <p class="text-xs text-woku-red mt-0.5">Unavailable — an ingredient in the recipe is archived</p>
                        </template>
                        <template x-if="! view.is_active && ! view.unavailable">
                            <p class="text-xs text-woku-muted mt-0.5">Disabled on POS</p>
                        </template>
                    </div>
                    <button type="button" @click="viewOpen = false"
                            class="shrink-0 w-8 h-8 flex items-center justify-center rounded-full text-woku-muted hover:text-woku-red hover:bg-black/5 dark:hover:bg-white/5"
                            aria-label="Close" title="Close">
                        <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                            <path d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div class="rounded-xl bg-woku-bg dark:bg-white/5 px-4 py-3">
                        <p class="<?php echo e($label); ?> mb-0">Price</p>
                        <p class="text-lg font-semibold tabular-nums">₱<span x-text="view.base_price.toFixed(2)"></span></p>
                    </div>
                    <div class="rounded-xl bg-woku-bg dark:bg-white/5 px-4 py-3">
                        <p class="<?php echo e($label); ?> mb-0">Can Make</p>
                        <template x-if="view.unavailable">
                            <p class="text-lg font-semibold text-woku-red">Unavailable</p>
                        </template>
                        <template x-if="! view.unavailable && view.can_make === null">
                            <p class="text-lg font-semibold text-woku-muted">Not tracked</p>
                        </template>
                        <template x-if="! view.unavailable && view.can_make !== null">
                            <p class="text-lg font-semibold tabular-nums">
                                <span x-text="view.can_make"></span>
                                <span class="text-sm font-normal text-woku-muted" x-text="view.can_make === 1 ? ' cup' : ' cups'"></span>
                            </p>
                        </template>
                    </div>
                </div>

                <div>
                    <p class="<?php echo e($label); ?>">Recipe (per cup)</p>
                    <div class="rounded-xl border border-black/5 dark:border-white/10 overflow-hidden">
                        <table class="w-full text-sm">
                            <tbody>
                                <template x-for="(ing, i) in view.recipe" :key="i">
                                    <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                                        <td class="px-3 py-2" x-text="ing.name"></td>
                                        <td class="px-3 py-2 text-right tabular-nums text-woku-muted">
                                            <span x-text="ing.quantity"></span>
                                            <span x-text="ing.unit"></span>
                                        </td>
                                    </tr>
                                </template>
                                <template x-if="view.recipe.length === 0">
                                    <tr>
                                        <td colspan="2" class="px-3 py-6 text-center text-woku-muted">
                                            No recipe on file for this product.
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <template x-if="view.has_toppings">
                        <p class="text-xs text-woku-muted mt-3">
                            This product offers toppings (Siomai, Lumpia, Egg). Toppings are priced and consumed separately.
                        </p>
                    </template>
                </div>

                <div class="flex justify-end mt-5">
                    <button type="button" @click="viewOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Close</button>
                </div>
            </div>
        </div>

        
        <div x-show="priceOpen" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @click.self="priceOpen = false" @keydown.escape.window="priceOpen = false">
            <form method="POST" :action="priceAction" class="<?php echo e($modal); ?>">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>
                <input type="hidden" name="_modal" value="price">
                <input type="hidden" name="price_id" :value="price.id ?? ''">

                <h3 class="font-semibold mb-1" x-text="price.name"></h3>
                <p class="text-sm text-woku-muted mb-4">New prices apply to orders from now on. Past receipts keep the price they were sold at.</p>

                <div>
                    <label class="<?php echo e($label); ?>">Price (₱)</label>
                    <input type="number" step="any" min="0" name="base_price" x-model="price.base_price" required class="<?php echo e($input); ?>">
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="priceOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Cancel</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">Save</button>
                </div>
            </form>
        </div>

        
        <div x-show="addOpen" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @click.self="addOpen = false" @keydown.escape.window="addOpen = false">
            <form method="POST" action="<?php echo e($storeUrl); ?>" class="<?php echo e($modal); ?>" style="max-width: 36rem;">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="_modal" value="add">

                <h3 class="font-semibold mb-4">Add Product</h3>

                <div class="space-y-3">
                    <div>
                        <label class="<?php echo e($label); ?>">Name</label>
                        <input type="text" name="menu_name" x-model="add.name" required maxlength="100" class="<?php echo e($input); ?>">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="<?php echo e($label); ?>">Category</label>
                            <select name="category" x-model="add.category" class="<?php echo e($select); ?>">
                                <option value="woku_fan" class="<?php echo e($option); ?>">Woku Fan</option>
                                <option value="fruit_soda" class="<?php echo e($option); ?>">Fruit Soda</option>
                                <option value="canned_drink" class="<?php echo e($option); ?>">Canned Drink</option>
                            </select>
                        </div>
                        <div>
                            <label class="<?php echo e($label); ?>">Price (₱)</label>
                            <input type="number" step="any" min="0" name="base_price" x-model="add.base_price" required class="<?php echo e($input); ?>">
                        </div>
                    </div>

                    <div>
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" name="has_toppings" value="1" x-model="add.has_toppings"
                                   class="rounded border-black/20 text-woku-red focus:ring-woku-red">
                            Offers toppings
                        </label>
                    </div>

                    <div>
                        <p class="<?php echo e($label); ?>">Recipe (per cup)</p>
                        <div class="space-y-2">
                            <template x-for="(line, index) in add.recipe" :key="index">
                                <div class="flex items-center gap-2">
                                    <select :name="'recipe[' + index + '][ingredient_id]'" x-model="line.ingredient_id" class="<?php echo e($select); ?>">
                                        <option value="" class="<?php echo e($option); ?>">Ingredient&hellip;</option>
                                        <template x-for="ing in ingredients" :key="ing.id">
                                            <option :value="ing.id" x-text="ing.name + ' (' + ing.unit + ')'" class="<?php echo e($option); ?>"></option>
                                        </template>
                                    </select>
                                    <input type="number" step="any" min="0" placeholder="Qty" :name="'recipe[' + index + '][quantity]'"
                                           x-model="line.quantity" class="<?php echo e($input); ?>" style="width: 7rem;">
                                    <button type="button" @click="add.recipe.splice(index, 1)" aria-label="Remove ingredient"
                                            class="shrink-0 w-8 h-8 flex items-center justify-center rounded-full text-woku-red hover:bg-red-50">
                                        <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                        <button type="button" @click="add.recipe.push({ ingredient_id: '', quantity: '' })"
                                class="mt-2 text-xs text-woku-muted dark:text-white/70 hover:text-woku-red">+ Add Ingredient</button>
                        <p class="text-xs text-woku-muted mt-2">
                            How much of each ingredient one cup uses. Canned drinks are 1:1 with their can — pick the can ingredient and quantity 1.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="addOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Cancel</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">Save</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('productsApp', () => ({
                items: <?php echo json_encode($itemsForJs, 15, 512) ?>,
                ingredients: <?php echo json_encode($allIngredientsForJs, 15, 512) ?>,
                viewOpen: false,
                priceOpen: <?php echo json_encode($modalAgain === 'price', 15, 512) ?>,
                addOpen: <?php echo json_encode($modalAgain === 'add', 15, 512) ?>,
                view: { id: null, name: '', category_label: '', base_price: 0, has_toppings: false, is_active: true, recipe: [], can_make: null, can_make_limiting: null, unavailable: false },
                price: <?php echo json_encode($priceState, 15, 512) ?>,
                add: <?php echo json_encode($addState, 15, 512) ?>,
                priceUrl: <?php echo json_encode($priceUrl, 15, 512) ?>,

                get priceAction() {
                    return this.priceUrl.replace('__ID__', this.price.id);
                },

                openView(id) {
                    const p = this.items[id];
                    this.view = { ...p };
                    this.viewOpen = true;
                },
                openPrice(id) {
                    const p = this.items[id];
                    this.price = { id: p.id, name: p.name, base_price: p.base_price };
                    this.priceOpen = true;
                },
                openAdd() {
                    this.add = {
                        name: '', category: 'woku_fan', base_price: '', has_toppings: false,
                        recipe: [{ ingredient_id: '', quantity: '' }],
                    };
                    this.addOpen = true;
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
<?php endif; ?><?php /**PATH C:\Users\Admin\wokupos\resources\views/inventory/products.blade.php ENDPATH**/ ?>