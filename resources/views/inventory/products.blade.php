<x-app-layout>
    <x-slot name="header">Products</x-slot>

    @php
        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark '
                . 'text-woku-ink dark:text-white text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-surface-dark dark:text-white';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/[0.08] dark:border-white/5';
        $modal = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/10 shadow-xl '
               . 'w-full max-w-lg p-4 sm:p-5 max-h-[90vh] overflow-y-auto';
        $pillOn = 'bg-woku-red text-white';
        $pillOff = 'bg-white dark:bg-woku-surface-dark text-woku-muted border border-black/5 dark:border-white/5';

        $primary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-white transition';

        $secondary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                   . 'border border-black/25 dark:border-white/30 text-woku-muted dark:text-white/70 hover:text-woku-red transition';

        // Recipe-line select and qty. Deliberately NOT using $input/$select
        // here because those carry `w-full`, which fights `flex-1` on the
        // select and pushes the qty to full width in the flex row.
        $recipeSelect = 'h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark '
                      . 'text-woku-ink dark:text-white text-sm focus:border-woku-red focus:ring-woku-red '
                      . 'dark:[color-scheme:dark] min-w-0 flex-1';
        $recipeQty = 'h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
                   . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
                   . 'focus:border-woku-red focus:ring-woku-red w-16 shrink-0 text-center';

        $categoryLabels = ['woku_fan' => 'Woku Fans', 'fruit_soda' => 'Fruit Sodas', 'canned_drink' => 'Drinks'];
        $tabs = ['' => 'All', 'woku_fan' => 'Woku Fans', 'fruit_soda' => 'Fruit Sodas', 'canned_drink' => 'Drinks', 'toppings' => 'Toppings'];

        $allIngredientsForJs = \App\Models\Ingredient::where('is_active', true)
            ->orderBy('ingredient_name')
            ->get(['ingredient_id', 'ingredient_name', 'unit', 'category'])
            ->map(fn ($i) => ['id' => (string) $i->ingredient_id, 'name' => $i->ingredient_name, 'unit' => $i->unit]);

        $toppingRecipeIngredients = \App\Models\Ingredient::where('is_active', true)
            ->where('category', 'raw')
            ->orderBy('ingredient_name')
            ->get(['ingredient_id', 'ingredient_name', 'unit']);

        $ingredientNames = \App\Models\Ingredient::pluck('ingredient_name', 'ingredient_id');

        $itemsForJs = $menuItems->mapWithKeys(function ($i) use ($menuCapacity, $categoryLabels) {
            $cap = $menuCapacity[$i->menu_item_id] ?? ['cups' => null, 'limiting' => null, 'unavailable' => false];

            $recipe = $i->ingredients->map(fn ($ing) => [
                'ingredient_id' => (string) $ing->ingredient_id,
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

        $toppingsForJs = $toppings->mapWithKeys(function ($t) {
            $recipe = $t->ingredients->map(fn ($ing) => [
                'ingredient_id' => (string) $ing->ingredient_id,
                'name' => $ing->ingredient_name,
                'unit' => $ing->unit,
                'quantity' => (float) $ing->pivot->estimate_portion,
            ])->values()->all();

            return [$t->topping_id => [
                'id' => $t->topping_id,
                'name' => $t->topping_name,
                'type' => $t->topping_type,
                'price' => (float) $t->price,
                'recipe' => $recipe,
            ]];
        });

        $modalAgain = old('_modal');

        $addState = [
            'name' => old('menu_name', ''),
            'category' => old('category', 'woku_fan'),
            'base_price' => old('base_price', ''),
            'has_toppings' => (bool) old('has_toppings', false),
            'recipe' => array_values(array_map(fn ($r) => [
                'ingredient_id' => isset($r['ingredient_id']) ? (string) $r['ingredient_id'] : '',
                'quantity' => $r['quantity'] ?? '',
            ], old('recipe', [['ingredient_id' => '', 'quantity' => '']]))),
        ];

        $editId = old('edit_id');
        $editProduct = $editId ? \App\Models\MenuItem::with('ingredients')->find($editId) : null;

        $editState = $editProduct ? [
            'id' => $editProduct->menu_item_id,
            'name' => old('menu_name', $editProduct->menu_name),
            'category' => old('category', $editProduct->category),
            'categoryLocked' => $editProduct->category === 'canned_drink',
            'base_price' => old('base_price', (float) $editProduct->base_price),
            'has_toppings' => (bool) old('has_toppings', $editProduct->has_toppings),
            'recipe' => array_values(array_map(
                fn ($r) => [
                    'ingredient_id' => isset($r['ingredient_id']) ? (string) $r['ingredient_id'] : '',
                    'quantity' => $r['quantity'] ?? '',
                ],
                old('recipe', $editProduct->ingredients->map(fn ($i) => [
                    'ingredient_id' => (string) $i->ingredient_id,
                    'quantity' => (float) $i->pivot->estimate_portion,
                ])->all() ?: [['ingredient_id' => '', 'quantity' => '']]),
            )),
        ] : [
            'id' => null,
            'name' => '',
            'category' => 'woku_fan',
            'categoryLocked' => false,
            'base_price' => '',
            'has_toppings' => false,
            'recipe' => [['ingredient_id' => '', 'quantity' => '']],
        ];

        $storeUrl = route('products.store');
        $updateUrl = route('products.update', ['menuItem' => '__ID__']);
        $storeToppingUrl = route('products.toppings.store');
        $updateToppingUrl = route('products.toppings.update', ['topping' => '__ID__']);
    @endphp

    @include('inventory._tabs')

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 text-sm rounded-lg px-4 py-2.5 border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20">{{ $errors->first() }}</div>
    @endif

    <div x-data="productsApp()">

        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:justify-between gap-3 mb-6">
            <div class="-mx-4 px-4 sm:mx-0 sm:px-0 flex gap-2 overflow-x-auto pb-1 sm:flex-wrap">
                @foreach ($tabs as $key => $tabLabel)
                    <a href="{{ route('products.index', array_filter(['category' => $key])) }}"
                       class="px-3 sm:px-4 py-1.5 rounded-full text-xs sm:text-sm font-medium whitespace-nowrap transition {{ ($filter ?? '') === $key ? $pillOn : $pillOff }}">
                        {{ $tabLabel }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($filter === 'toppings' || $filter === null)
                    <button type="button" @click="openAddTopping()" class="{{ $secondary }}">
                        + Add Topping
                    </button>
                @endif
                @if ($filter !== 'toppings')
                    <button type="button" @click="openAdd()" class="{{ $primary }}">+ Add Product</button>
                @endif
            </div>
        </div>

        @foreach ($menuItems->groupBy('category') as $category => $items)
            <div class="bg-woku-bg dark:bg-white/[0.04] border-y border-black/[0.06] dark:border-white/5 px-3 sm:px-4 py-2 rounded-lg mb-2">
                <p class="text-xs font-semibold text-woku-muted uppercase tracking-wide">{{ $categoryLabels[$category] ?? $category }}</p>
            </div>

            <div class="{{ $card }} overflow-x-auto mb-6">
                <table class="w-full text-sm min-w-[600px]">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-woku-muted bg-woku-band dark:bg-white/[0.06] border-b border-black/[0.08] dark:border-white/5">
                            <th class="px-3 sm:px-4 py-3 font-medium">Product</th>
                            <th class="px-3 sm:px-4 py-3 font-medium text-right">Price</th>
                            <th class="px-3 sm:px-4 py-3 font-medium">Servings</th>
                            <th class="px-3 sm:px-4 py-3 font-medium">POS Status</th>
                            <th class="px-3 sm:px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            @php
                                $cap = $menuCapacity[$item->menu_item_id] ?? ['cups' => null, 'limiting' => null, 'unavailable' => false];
                                $cups = $cap['cups'];
                                $limiting = $cap['limiting'];
                                $unavailable = $cap['unavailable'] ?? false;
                            @endphp
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0 {{ $item->is_active ? '' : 'opacity-60' }}">
                                <td class="px-3 sm:px-4 py-3 font-medium">{{ $item->menu_name }}</td>
                                <td class="px-3 sm:px-4 py-3 text-right text-woku-muted">₱{{ number_format($item->base_price, 2) }}</td>
                                <td class="px-3 sm:px-4 py-3">
                                    @if ($unavailable)
                                        <span class="woku-badge-danger">Ingredient archived</span>
                                    @elseif ($cups === null)
                                        <span class="text-woku-muted">Not tracked</span>
                                    @else
                                        <span class="font-medium {{ $cups === 0 ? 'text-woku-red' : ($cups <= 5 ? 'text-amber-600' : '') }}">
                                            {{ number_format($cups) }} {{ $cups === 1 ? 'serving' : 'servings' }}
                                        </span>
                                        @if ($limiting)
                                            <span class="text-xs text-woku-muted">&middot; limited by {{ $ingredientNames[$limiting] ?? 'an ingredient' }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-3 sm:px-4 py-3">
                                    @if ($item->is_active)
                                        <span class="woku-badge-ok">Enabled</span>
                                    @else
                                        <span class="woku-badge-neutral">Disabled</span>
                                    @endif
                                </td>
                                <td class="px-3 sm:px-4 py-3 text-right whitespace-nowrap">
                                    <button type="button" @click="openView({{ $item->menu_item_id }})" class="woku-btn-neutral mr-1.5">View</button>
                                    <button type="button" @click="openEdit({{ $item->menu_item_id }})" class="woku-btn-neutral mr-1.5">Edit</button>
                                    <form method="POST" action="{{ route('products.toggle', $item) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="{{ $item->is_active ? 'woku-btn-warn' : 'woku-btn-ok' }}">{{ $item->is_active ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach

        @if ($filter === null || $filter === 'toppings')
            <div class="bg-woku-bg dark:bg-white/[0.04] border-y border-black/[0.06] dark:border-white/5 px-3 sm:px-4 py-2 rounded-lg mb-2">
                <p class="text-xs font-semibold text-woku-muted uppercase tracking-wide">Toppings</p>
            </div>

            <div class="{{ $card }} overflow-x-auto">
                <table class="w-full text-sm min-w-[720px]">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-woku-muted bg-woku-band dark:bg-white/[0.06] border-b border-black/[0.08] dark:border-white/5">
                            <th class="px-3 sm:px-4 py-3 font-medium">Topping</th>
                            <th class="px-3 sm:px-4 py-3 font-medium">Type</th>
                            <th class="px-3 sm:px-4 py-3 font-medium text-right">Price</th>
                            <th class="px-3 sm:px-4 py-3 font-medium">Servings</th>
                            <th class="px-3 sm:px-4 py-3 font-medium">POS Status</th>
                            <th class="px-3 sm:px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($toppings as $topping)
                            @php
                                $cap = $toppingCapacity[$topping->topping_id] ?? ['cups' => null, 'limiting' => null, 'unavailable' => false];
                                $servings = $cap['cups'];
                                $limiting = $cap['limiting'];
                                $unavailable = $cap['unavailable'] ?? false;
                            @endphp
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0 {{ $topping->is_active ? '' : 'opacity-60' }}">
                                <td class="px-3 sm:px-4 py-3 font-medium">{{ $topping->topping_name }}</td>
                                <td class="px-3 sm:px-4 py-3 text-woku-muted capitalize">{{ $topping->topping_type }}</td>
                                <td class="px-3 sm:px-4 py-3 text-right text-woku-muted">₱{{ number_format($topping->price, 2) }}</td>
                                <td class="px-3 sm:px-4 py-3">
                                    @if ($unavailable)
                                        <span class="woku-badge-danger">Ingredient archived</span>
                                    @elseif ($servings === null)
                                        <span class="text-woku-muted">Not tracked</span>
                                    @else
                                        <span class="font-medium {{ $servings === 0 ? 'text-woku-red' : ($servings <= 5 ? 'text-amber-600' : '') }}">
                                            {{ number_format($servings) }} {{ $servings === 1 ? 'serving' : 'servings' }}
                                        </span>
                                        @if ($limiting)
                                            <span class="text-xs text-woku-muted">&middot; limited by {{ $ingredientNames[$limiting] ?? 'an ingredient' }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-3 sm:px-4 py-3">
                                    @if ($topping->is_active)
                                        <span class="woku-badge-ok">Enabled</span>
                                    @else
                                        <span class="woku-badge-neutral">Disabled</span>
                                    @endif
                                </td>
                                <td class="px-3 sm:px-4 py-3 text-right whitespace-nowrap">
                                    <button type="button" @click="openEditTopping({{ $topping->topping_id }})" class="woku-btn-neutral mr-1.5">Edit</button>
                                    <form method="POST" action="{{ route('products.toppings.toggle', $topping) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="{{ $topping->is_active ? 'woku-btn-warn' : 'woku-btn-ok' }}">{{ $topping->is_active ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- View product modal --}}
        <div x-show="viewOpen" x-cloak style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3 sm:p-4"
             @click.self="viewOpen = false" @keydown.escape.window="viewOpen = false">
            <div class="{{ $modal }}" style="max-width: 36rem;">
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
                        <p class="{{ $label }} mb-0">Price</p>
                        <p class="text-lg font-semibold tabular-nums">₱<span x-text="view.base_price.toFixed(2)"></span></p>
                    </div>
                    <div class="rounded-xl bg-woku-bg dark:bg-white/5 px-4 py-3">
                        <p class="{{ $label }} mb-0">Servings</p>
                        <template x-if="view.unavailable">
                            <p class="text-lg font-semibold text-woku-red">Unavailable</p>
                        </template>
                        <template x-if="! view.unavailable && view.can_make === null">
                            <p class="text-lg font-semibold text-woku-muted">Not tracked</p>
                        </template>
                        <template x-if="! view.unavailable && view.can_make !== null">
                            <p class="text-lg font-semibold tabular-nums">
                                <span x-text="view.can_make"></span>
                                <span class="text-sm font-normal text-woku-muted" x-text="view.can_make === 1 ? ' serving' : ' servings'"></span>
                            </p>
                        </template>
                    </div>
                </div>

                <div>
                    <p class="{{ $label }}">Recipe (per cup)</p>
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

        {{-- Edit product modal --}}
        <div x-show="editOpen" x-cloak style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3 sm:p-4"
             @click.self="editOpen = false" @keydown.escape.window="editOpen = false">
            <form method="POST" :action="editAction" class="{{ $modal }}" style="max-width: 36rem;">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="edit">
                <input type="hidden" name="edit_id" :value="edit.id ?? ''">

                <h3 class="font-semibold mb-4" x-text="'Edit ' + (edit.name || 'product')"></h3>

                <div class="space-y-3">
                    <div>
                        <label class="{{ $label }}">Name</label>
                        <input type="text" name="menu_name" x-model="edit.name" required maxlength="100" class="{{ $input }}">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="{{ $label }}">Category</label>

                            <template x-if="edit.categoryLocked">
                                <div>
                                    <select disabled class="{{ $select }} opacity-60 cursor-not-allowed">
                                        <option value="canned_drink" class="{{ $option }}">Canned Drink</option>
                                    </select>
                                    <input type="hidden" name="category" value="canned_drink">
                                    <p class="text-xs text-woku-muted mt-1">A canned drink's category can't be changed.</p>
                                </div>
                            </template>

                            <template x-if="! edit.categoryLocked">
                                <select name="category" x-model="edit.category" class="{{ $select }}">
                                    <option value="woku_fan" class="{{ $option }}">Woku Fan</option>
                                    <option value="fruit_soda" class="{{ $option }}">Fruit Soda</option>
                                    <option value="canned_drink" class="{{ $option }}">Canned Drink</option>
                                </select>
                            </template>
                        </div>
                        <div>
                            <label class="{{ $label }}">Price (₱)</label>
                            <input type="number" step="any" min="0" name="base_price" x-model="edit.base_price" required class="{{ $input }}">
                        </div>
                    </div>

                    <div>
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" name="has_toppings" value="1" x-model="edit.has_toppings"
                                   class="rounded border-black/20 text-woku-red focus:ring-woku-red">
                            Offers toppings
                        </label>
                    </div>

                    <div>
                        <p class="{{ $label }}">Recipe (per cup)</p>
                        <div class="space-y-2">
                            <template x-for="(line, index) in edit.recipe" :key="index">
                                <div class="flex items-center gap-2">
                                    <select :name="'recipe[' + index + '][ingredient_id]'"
                                            x-model="line.ingredient_id"
                                            class="{{ $recipeSelect }}">
                                        <option value="" class="{{ $option }}">Ingredient&hellip;</option>
                                        @foreach ($allIngredientsForJs as $ing)
                                            <option value="{{ $ing['id'] }}" class="{{ $option }}">{{ $ing['name'] }} ({{ $ing['unit'] }})</option>
                                        @endforeach
                                    </select>
                                    <input type="number" step="any" min="0" placeholder="Qty"
                                           :name="'recipe[' + index + '][quantity]'"
                                           x-model="line.quantity"
                                           class="{{ $recipeQty }}">
                                    <button type="button" @click="edit.recipe.splice(index, 1)" aria-label="Remove ingredient"
                                            class="shrink-0 w-8 h-8 flex items-center justify-center rounded-full text-woku-red hover:bg-red-50">
                                        <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                        <button type="button" @click="edit.recipe.push({ ingredient_id: '', quantity: '' })"
                                class="mt-2 text-xs text-woku-muted dark:text-white/70 hover:text-woku-red">+ Add Ingredient</button>
                        <p class="text-xs text-woku-muted mt-2">
                            How much of each ingredient one cup uses. Canned drinks are 1:1 with their can — pick the can ingredient and quantity 1.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 mt-5">
                    <button type="button" @click="editOpen = false"
                            class="w-full sm:w-auto px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Cancel</button>
                    <button type="submit"
                            class="w-full sm:w-auto px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">Save</button>
                </div>
            </form>
        </div>

        {{-- Add product modal --}}
        <div x-show="addOpen" x-cloak style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3 sm:p-4"
             @click.self="addOpen = false" @keydown.escape.window="addOpen = false">
            <form method="POST" action="{{ $storeUrl }}" class="{{ $modal }}" style="max-width: 36rem;">
                @csrf
                <input type="hidden" name="_modal" value="add">

                <h3 class="font-semibold mb-4">Add Product</h3>

                <div class="space-y-3">
                    <div>
                        <label class="{{ $label }}">Name</label>
                        <input type="text" name="menu_name" x-model="add.name" required maxlength="100" class="{{ $input }}">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="{{ $label }}">Category</label>
                            <select name="category" x-model="add.category" class="{{ $select }}">
                                <option value="woku_fan" class="{{ $option }}">Woku Fan</option>
                                <option value="fruit_soda" class="{{ $option }}">Fruit Soda</option>
                                <option value="canned_drink" class="{{ $option }}">Canned Drink</option>
                            </select>
                        </div>
                        <div>
                            <label class="{{ $label }}">Price (₱)</label>
                            <input type="number" step="any" min="0" name="base_price" x-model="add.base_price" required class="{{ $input }}">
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
                        <p class="{{ $label }}">Recipe (per cup)</p>
                        <div class="space-y-2">
                            <template x-for="(line, index) in add.recipe" :key="index">
                                <div class="flex items-center gap-2">
                                    <select :name="'recipe[' + index + '][ingredient_id]'"
                                            x-model="line.ingredient_id"
                                            class="{{ $recipeSelect }}">
                                        <option value="" class="{{ $option }}">Ingredient&hellip;</option>
                                        @foreach ($allIngredientsForJs as $ing)
                                            <option value="{{ $ing['id'] }}" class="{{ $option }}">{{ $ing['name'] }} ({{ $ing['unit'] }})</option>
                                        @endforeach
                                    </select>
                                    <input type="number" step="any" min="0" placeholder="Qty"
                                           :name="'recipe[' + index + '][quantity]'"
                                           x-model="line.quantity"
                                           class="{{ $recipeQty }}">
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

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 mt-5">
                    <button type="button" @click="addOpen = false"
                            class="w-full sm:w-auto px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Cancel</button>
                    <button type="submit"
                            class="w-full sm:w-auto px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">Save</button>
                </div>
            </form>
        </div>

        {{-- Add / Edit Topping modal --}}
        <div x-show="toppingOpen" x-cloak style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3 sm:p-4"
             @click.self="toppingOpen = false" @keydown.escape.window="toppingOpen = false">
            <form method="POST" :action="toppingAction" class="{{ $modal }}" style="max-width: 36rem;">
                @csrf
                <template x-if="topping.id">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <h3 class="font-semibold mb-4" x-text="topping.id ? 'Edit Topping' : 'Add Topping'"></h3>

                <div class="space-y-3">
                    <div>
                        <label class="{{ $label }}">Name</label>
                        <input type="text" name="topping_name" x-model="topping.name" required maxlength="50" class="{{ $input }}">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="{{ $label }}">Type</label>
                            <select name="topping_type" x-model="topping.type" class="{{ $select }}">
                                <option value="base" class="{{ $option }}">Base</option>
                                <option value="extra" class="{{ $option }}">Extra</option>
                            </select>
                        </div>
                        <div>
                            <label class="{{ $label }}">Price (₱)</label>
                            <input type="number" step="any" min="0" name="price" x-model="topping.price" required class="{{ $input }}">
                        </div>
                    </div>

                    <div>
                        <p class="{{ $label }}">Recipe (per serving)</p>
                        <div class="space-y-2">
                            <template x-for="(line, index) in topping.recipe" :key="index">
                                <div class="flex items-center gap-2">
                                    <select :name="'recipe[' + index + '][ingredient_id]'"
                                            x-model="line.ingredient_id"
                                            class="{{ $recipeSelect }}">
                                        <option value="" class="{{ $option }}">Ingredient&hellip;</option>
                                        @foreach ($toppingRecipeIngredients as $ing)
                                            <option value="{{ $ing->ingredient_id }}" class="{{ $option }}">{{ $ing->ingredient_name }} ({{ $ing->unit }})</option>
                                        @endforeach
                                    </select>
                                    <input type="number" step="any" min="0" placeholder="Qty"
                                           :name="'recipe[' + index + '][quantity]'"
                                           x-model="line.quantity"
                                           class="{{ $recipeQty }}">
                                    <button type="button" @click="topping.recipe.splice(index, 1)" aria-label="Remove ingredient"
                                            class="shrink-0 w-8 h-8 flex items-center justify-center rounded-full text-woku-red hover:bg-red-50">
                                        <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                        <button type="button" @click="topping.recipe.push({ ingredient_id: '', quantity: '' })"
                                class="mt-2 text-xs text-woku-muted dark:text-white/70 hover:text-woku-red">+ Add Ingredient</button>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 mt-5">
                    <button type="button" @click="toppingOpen = false"
                            class="w-full sm:w-auto px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Cancel</button>
                    <button type="submit"
                            class="w-full sm:w-auto px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">Save</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('productsApp', () => ({
                items: @json($itemsForJs),
                toppings: @json($toppingsForJs),

                viewOpen: false,
                editOpen: @json($modalAgain === 'edit'),
                addOpen: @json($modalAgain === 'add'),
                toppingOpen: @json($modalAgain === 'topping'),

                view: { id: null, name: '', category_label: '', base_price: 0, has_toppings: false, is_active: true, recipe: [], can_make: null, can_make_limiting: null, unavailable: false },
                edit: @json($editState),
                add: @json($addState),
                topping: { id: null, name: '', type: 'base', price: '', recipe: [{ ingredient_id: '', quantity: '' }] },

                updateUrl: @json($updateUrl),
                storeToppingUrl: @json($storeToppingUrl),
                updateToppingUrl: @json($updateToppingUrl),

                get editAction() {
                    return this.updateUrl.replace('__ID__', this.edit.id);
                },

                get toppingAction() {
                    return this.topping.id
                        ? this.updateToppingUrl.replace('__ID__', this.topping.id)
                        : this.storeToppingUrl;
                },

                openView(id) {
                    const p = this.items[id];
                    this.view = { ...p };
                    this.viewOpen = true;
                },

                openEdit(id) {
                    const p = this.items[id];
                    if (! p) return;

                    this.edit = {
                        id: p.id,
                        name: p.name,
                        category: p.category,
                        categoryLocked: p.category === 'canned_drink',
                        base_price: p.base_price,
                        has_toppings: p.has_toppings,
                        recipe: p.recipe.length
                            ? p.recipe.map(r => ({
                                ingredient_id: String(r.ingredient_id),
                                quantity: r.quantity,
                            }))
                            : [{ ingredient_id: '', quantity: '' }],
                    };
                    this.editOpen = true;
                },

                openAdd() {
                    this.add = {
                        name: '', category: 'woku_fan', base_price: '', has_toppings: false,
                        recipe: [{ ingredient_id: '', quantity: '' }],
                    };
                    this.addOpen = true;
                },

                openAddTopping() {
                    this.topping = {
                        id: null,
                        name: '',
                        type: 'base',
                        price: '',
                        recipe: [{ ingredient_id: '', quantity: '' }],
                    };
                    this.toppingOpen = true;
                },

                openEditTopping(id) {
                    const t = this.toppings[id];
                    if (! t) return;

                    this.topping = {
                        id: t.id,
                        name: t.name,
                        type: t.type,
                        price: t.price,
                        recipe: t.recipe.length
                            ? t.recipe.map(r => ({ ingredient_id: String(r.ingredient_id), quantity: r.quantity }))
                            : [{ ingredient_id: '', quantity: '' }],
                    };
                    this.toppingOpen = true;
                },
            }));
        });
    </script>
</x-app-layout>