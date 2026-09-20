<x-app-layout>
    <x-slot name="header">Inventory</x-slot>

    @php
        $input = 'w-full h-10 rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black/60 '
               . 'text-woku-ink dark:text-woku-cream placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5';
        $modal = 'bg-white dark:bg-woku-black rounded-2xl border border-black/5 dark:border-white/10 shadow-xl '
               . 'w-full max-w-md p-5 max-h-[90vh] overflow-y-auto';
        $pillOn = 'bg-woku-red text-woku-cream';
        $pillOff = 'bg-white dark:bg-woku-black/40 text-woku-muted border border-black/5 dark:border-white/5';
        $toggle = 'text-xs text-woku-muted hover:text-woku-red';

        $categoryLabels = ['woku_fan' => 'Woku Fans', 'fruit_soda' => 'Fruit Sodas', 'canned_drink' => 'Drinks'];
        $tabs = ['' => 'All', 'woku_fan' => 'Woku Fans', 'fruit_soda' => 'Fruit Sodas', 'canned_drink' => 'Drinks', 'toppings' => 'Toppings'];

        $primary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-woku-cream transition';
        $select = 'w-full h-10 rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black '
                . 'text-woku-ink dark:text-woku-cream text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-black dark:text-woku-cream';

        // Every product, for the edit modals
        $itemsForJs = $menuItems->mapWithKeys(fn ($i) => [$i->id => [
            'id' => $i->id,
            'name' => $i->name,
            'counted' => $i->isCounted(),
            'has_toppings' => (bool) $i->has_toppings,
            'base_price' => (float) $i->base_price,
            'price_with_toppings' => $i->price_with_toppings === null ? '' : (float) $i->price_with_toppings,
            'quantity_on_hand' => (int) $i->quantity_on_hand,
            'min_stock_threshold' => (int) $i->min_stock_threshold,
        ]]);

        // After a failed save, reopen the right modal with what the admin typed
        $modalAgain = old('_modal');
        $stockState = [
            'id' => $modalAgain === 'stock' ? (old('editing_id') ?: null) : null,
            'name' => $itemsForJs[old('editing_id')]['name'] ?? '',
            'quantity_on_hand' => old('quantity_on_hand', 0),
            'original_quantity' => old('original_quantity', 0),
            'min_stock_threshold' => old('min_stock_threshold', 0),
            'reason' => old('reason', ''),
        ];
        $priceState = [
            'id' => $modalAgain === 'price' ? (old('price_id') ?: null) : null,
            'name' => $itemsForJs[old('price_id')]['name'] ?? '',
            'has_toppings' => $itemsForJs[old('price_id')]['has_toppings'] ?? false,
            'base_price' => old('base_price', ''),
            'price_with_toppings' => old('price_with_toppings', ''),
        ];
        $addState = [
            'name' => old('name', ''),
            'category' => old('category', 'woku_fan'),
            'base_price' => old('base_price', ''),
            'has_toppings' => (bool) old('has_toppings', false),
            'price_with_toppings' => old('price_with_toppings', ''),
            'quantity_on_hand' => old('quantity_on_hand', 0),
            'min_stock_threshold' => old('min_stock_threshold', 0),
            'recipe' => array_values(old('recipe', [['ingredient_id' => '', 'quantity' => '']])),
        ];
        $ingredientsForRecipe = $recipeIngredients->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'unit' => $i->unit])->values();
        $storeUrl = route('products.store');
        $stockUrl = route('products.stock', ['menuItem' => '__ID__']);
        $priceUrl = route('products.price', ['menuItem' => '__ID__']);
    @endphp

    @include('inventory._tabs')

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
            {{ session('status') }}
        </div>
    @endif

    <div x-data="productsApp()">

        {{-- Filters + add --}}
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div class="flex gap-2 overflow-x-auto pb-1">
                @foreach ($tabs as $key => $tabLabel)
                    <a href="{{ route('products.index', array_filter(['category' => $key])) }}"
                       class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition {{ ($filter ?? '') === $key ? $pillOn : $pillOff }}">
                        {{ $tabLabel }}
                    </a>
                @endforeach
            </div>

            <button type="button" @click="openAdd()" class="{{ $primary }}">+ Add Product</button>
        </div>

        {{-- Menu items, one card per category --}}
        @foreach ($menuItems->groupBy('category') as $category => $items)
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-2">{{ $categoryLabels[$category] ?? $category }}</p>
            <div class="{{ $card }} overflow-x-auto mb-6">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                            <th class="px-4 py-3 font-medium">Product</th>
                            <th class="px-4 py-3 font-medium">Price</th>
                            <th class="px-4 py-3 font-medium">{{ $category === 'canned_drink' ? 'In Stock' : 'Can Make' }}</th>
                            <th class="px-4 py-3 font-medium">On the POS</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            @php
                                $cups = $menuCapacity[$item->id]['cups'];
                                $limiting = $menuCapacity[$item->id]['limiting'];
                            @endphp
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0 {{ $item->is_active ? '' : 'opacity-60' }}">
                                <td class="px-4 py-3 font-medium">{{ $item->name }}</td>
                                <td class="px-4 py-3 text-woku-muted">
                                    ₱{{ number_format($item->base_price, 2) }}
                                    @if ($item->price_with_toppings !== null)
                                        <span class="text-xs">/ ₱{{ number_format($item->price_with_toppings, 2) }} with topping</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($item->isCounted())
                                        @php
                                            $onHand = (int) $item->quantity_on_hand;
                                            $lowCans = $onHand > 0 && $onHand <= (int) $item->min_stock_threshold;
                                        @endphp
                                        <span class="font-medium {{ $onHand === 0 ? 'text-woku-red' : ($lowCans ? 'text-amber-600' : '') }}">
                                            {{ number_format($onHand) }} {{ $onHand === 1 ? 'can' : 'cans' }}
                                        </span>
                                        @if ($onHand === 0)
                                            <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-red-50 text-woku-red">Out of stock</span>
                                        @elseif ($lowCans)
                                            <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-amber-50 text-amber-700">Low</span>
                                        @endif
                                    @elseif ($cups === null)
                                        <span class="text-woku-muted">Not tracked</span>
                                    @else
                                        <span class="font-medium {{ $cups === 0 ? 'text-woku-red' : ($cups <= 5 ? 'text-amber-600' : '') }}">
                                            {{ number_format($cups) }} {{ $cups === 1 ? 'cup' : 'cups' }}
                                        </span>
                                        @if ($limiting)
                                            <span class="text-xs text-woku-muted">&middot; limited by {{ $ingredientNames[$limiting] ?? 'an ingredient' }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($item->is_active)
                                        <span class="text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700">Enabled</span>
                                    @else
                                        <span class="text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-woku-sand dark:bg-white/10 text-woku-muted">Disabled</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button type="button" @click="openPrice({{ $item->id }})" class="{{ $toggle }} mr-3">Edit Price</button>
                                    @if ($item->isCounted())
                                        <button type="button" @click="openEdit({{ $item->id }})" class="{{ $toggle }} mr-3">Edit Stock</button>
                                    @endif
                                    <form method="POST" action="{{ route('products.toggle', $item) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="{{ $toggle }}">{{ $item->is_active ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach

        {{-- Toppings --}}
        @if ($filter === null || $filter === 'toppings')
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-2">Toppings</p>
            <div class="{{ $card }} overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                            <th class="px-4 py-3 font-medium">Topping</th>
                            <th class="px-4 py-3 font-medium">Can Serve</th>
                            <th class="px-4 py-3 font-medium">On the POS</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($toppings as $topping)
                            @php
                                $servings = $toppingCapacity[$topping->id]['cups'];
                                $limiting = $toppingCapacity[$topping->id]['limiting'];
                            @endphp
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0 {{ $topping->is_active ? '' : 'opacity-60' }}">
                                <td class="px-4 py-3 font-medium">{{ $topping->name }}</td>
                                <td class="px-4 py-3">
                                    @if ($servings === null)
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
                                <td class="px-4 py-3">
                                    @if ($topping->is_active)
                                        <span class="text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700">Enabled</span>
                                    @else
                                        <span class="text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-woku-sand dark:bg-white/10 text-woku-muted">Disabled</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('products.toppings.toggle', $topping) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="{{ $toggle }}">{{ $topping->is_active ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- Edit stock modal (canned drinks) --}}
        <div x-show="stockOpen" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @click.self="stockOpen = false" @keydown.escape.window="stockOpen = false">
            <form method="POST" :action="stockAction" class="{{ $modal }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="stock">
                <input type="hidden" name="editing_id" :value="stock.id ?? ''">
                <input type="hidden" name="original_quantity" :value="stock.original_quantity">

                <h3 class="font-semibold mb-1" x-text="stock.name"></h3>
                <p class="text-sm text-woku-muted mb-4">Canned drinks are counted in cans.</p>

                @if ($errors->any() && $modalAgain === 'stock')
                    <p class="mb-3 text-sm text-woku-red bg-red-50 rounded-lg px-3 py-2">{{ $errors->first() }}</p>
                @endif

                <div class="space-y-3">
                    <div>
                        <label class="{{ $label }}">Cans on hand</label>
                        <input type="number" step="1" min="0" name="quantity_on_hand" x-model="stock.quantity_on_hand" required class="{{ $input }}">
                    </div>

                    <div>
                        <label class="{{ $label }}">Low-stock threshold</label>
                        <input type="number" step="1" min="0" name="min_stock_threshold" x-model="stock.min_stock_threshold" required class="{{ $input }}">
                    </div>

                    <div x-show="quantityEdited">
                        <label class="{{ $label }}">Reason for changing the count</label>
                        <input type="text" name="reason" x-model="stock.reason" maxlength="255" :required="quantityEdited"
                               placeholder="e.g. Physical count, damaged cans" class="{{ $input }}">
                    </div>
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="stockOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/10 dark:border-white/10">Cancel</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-woku-cream transition">Save</button>
                </div>
            </form>
        </div>

        {{-- Edit price modal --}}
        <div x-show="priceOpen" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @click.self="priceOpen = false" @keydown.escape.window="priceOpen = false">
            <form method="POST" :action="priceAction" class="{{ $modal }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="price">
                <input type="hidden" name="price_id" :value="price.id ?? ''">

                <h3 class="font-semibold mb-1" x-text="price.name"></h3>
                <p class="text-sm text-woku-muted mb-4">New prices apply to orders from now on. Past receipts keep the price they were sold at.</p>

                @if ($errors->any() && $modalAgain === 'price')
                    <p class="mb-3 text-sm text-woku-red bg-red-50 rounded-lg px-3 py-2">{{ $errors->first() }}</p>
                @endif

                <div class="space-y-3">
                    <div>
                        <label class="{{ $label }}">Price (₱)</label>
                        <input type="number" step="any" min="0" name="base_price" x-model="price.base_price" required class="{{ $input }}">
                    </div>
                    <div x-show="price.has_toppings">
                        <label class="{{ $label }}">Price With Toppings (₱)</label>
                        <input type="number" step="any" min="0" name="price_with_toppings" x-model="price.price_with_toppings"
                               :required="price.has_toppings" class="{{ $input }}">
                    </div>
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="priceOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/10 dark:border-white/10">Cancel</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-woku-cream transition">Save</button>
                </div>
            </form>
        </div>

        {{-- Add product modal --}}
        <div x-show="addOpen" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @click.self="addOpen = false" @keydown.escape.window="addOpen = false">
            <form method="POST" action="{{ $storeUrl }}" class="{{ $modal }}" style="max-width: 32rem;">
                @csrf
                <input type="hidden" name="_modal" value="add">

                <h3 class="font-semibold mb-4">Add Product</h3>

                @if ($errors->any() && $modalAgain === 'add')
                    <p class="mb-3 text-sm text-woku-red bg-red-50 rounded-lg px-3 py-2">{{ $errors->first() }}</p>
                @endif

                <div class="space-y-3">
                    <div>
                        <label class="{{ $label }}">Name</label>
                        <input type="text" name="name" x-model="add.name" required maxlength="100" class="{{ $input }}">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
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

                    {{-- Made to order: toppings + recipe --}}
                    <template x-if="add.category !== 'canned_drink'">
                        <div class="space-y-3">
                            <div>
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="has_toppings" value="1" x-model="add.has_toppings"
                                           class="rounded border-black/20 text-woku-red focus:ring-woku-red">
                                    Offers toppings
                                </label>
                            </div>
                            <div x-show="add.has_toppings">
                                <label class="{{ $label }}">Price With Toppings (₱)</label>
                                <input type="number" step="any" min="0" name="price_with_toppings" x-model="add.price_with_toppings"
                                       :required="add.has_toppings" class="{{ $input }}">
                            </div>

                            <div>
                                <p class="{{ $label }}">Recipe (per cup)</p>
                                <div class="space-y-2">
                                    <template x-for="(line, index) in add.recipe" :key="index">
                                        <div class="flex items-center gap-2">
                                            <select :name="'recipe[' + index + '][ingredient_id]'" x-model="line.ingredient_id" class="{{ $select }}">
                                                <option value="" class="{{ $option }}">Ingredient&hellip;</option>
                                                <template x-for="ing in ingredients" :key="ing.id">
                                                    <option :value="ing.id" x-text="ing.name + ' (' + ing.unit + ')'" class="{{ $option }}"></option>
                                                </template>
                                            </select>
                                            <input type="number" step="any" min="0" placeholder="Qty" :name="'recipe[' + index + '][quantity]'"
                                                   x-model="line.quantity" class="{{ $input }}" style="width: 6rem;">
                                            <button type="button" @click="add.recipe.splice(index, 1)" aria-label="Remove ingredient"
                                                    class="shrink-0 w-8 h-8 flex items-center justify-center rounded-full text-woku-red hover:bg-red-50">
                                                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                                <button type="button" @click="add.recipe.push({ ingredient_id: '', quantity: '' })"
                                        class="mt-2 text-xs text-woku-muted hover:text-woku-red">+ Add Ingredient</button>
                                <p class="text-xs text-woku-muted mt-2">
                                    How much of each ingredient one cup uses. A Spork and Packaging are added to every cup automatically.
                                    Without a recipe, ingredient stock isn't tracked for this product.
                                </p>
                            </div>
                        </div>
                    </template>

                    {{-- Canned drinks: counted in cans --}}
                    <template x-if="add.category === 'canned_drink'">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="{{ $label }}">Opening Stock (Cans)</label>
                                <input type="number" step="1" min="0" name="quantity_on_hand" x-model="add.quantity_on_hand" class="{{ $input }}">
                            </div>
                            <div>
                                <label class="{{ $label }}">Low-Stock Threshold</label>
                                <input type="number" step="1" min="0" name="min_stock_threshold" x-model="add.min_stock_threshold" class="{{ $input }}">
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="addOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/10 dark:border-white/10">Cancel</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-woku-cream transition">Save</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('productsApp', () => ({
                items: @json($itemsForJs),
                ingredients: @json($ingredientsForRecipe),
                stockOpen: @json($modalAgain === 'stock'),
                priceOpen: @json($modalAgain === 'price'),
                addOpen: @json($modalAgain === 'add'),
                stock: @json($stockState),
                price: @json($priceState),
                add: @json($addState),
                stockUrl: @json($stockUrl),
                priceUrl: @json($priceUrl),

                get stockAction() {
                    return this.stockUrl.replace('__ID__', this.stock.id);
                },
                get priceAction() {
                    return this.priceUrl.replace('__ID__', this.price.id);
                },

                // A reason is required once the can count is changed
                get quantityEdited() {
                    return Number(this.stock.quantity_on_hand) !== Number(this.stock.original_quantity);
                },

                openEdit(id) {
                    const p = this.items[id];
                    this.stock = {
                        id: p.id, name: p.name,
                        quantity_on_hand: p.quantity_on_hand, original_quantity: p.quantity_on_hand,
                        min_stock_threshold: p.min_stock_threshold, reason: '',
                    };
                    this.stockOpen = true;
                },
                openPrice(id) {
                    const p = this.items[id];
                    this.price = { id: p.id, name: p.name, has_toppings: p.has_toppings, base_price: p.base_price, price_with_toppings: p.price_with_toppings };
                    this.priceOpen = true;
                },
                openAdd() {
                    this.add = {
                        name: '', category: 'woku_fan', base_price: '', has_toppings: false, price_with_toppings: '',
                        quantity_on_hand: 0, min_stock_threshold: 0, recipe: [{ ingredient_id: '', quantity: '' }],
                    };
                    this.addOpen = true;
                },
            }));
        });
    </script>
</x-app-layout>
