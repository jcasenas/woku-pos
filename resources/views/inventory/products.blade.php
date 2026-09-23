<x-app-layout>
    <x-slot name="header">Products</x-slot>

    @php
        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-woku-cream placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-black '
                . 'text-woku-ink dark:text-woku-cream text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-black dark:text-woku-cream';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5';
        $modal = 'bg-white dark:bg-woku-black rounded-2xl border border-black/5 dark:border-white/10 shadow-xl '
               . 'w-full max-w-lg p-5 max-h-[90vh] overflow-y-auto';
        $pillOn = 'bg-woku-red text-woku-cream';
        $pillOff = 'bg-white dark:bg-woku-black/40 text-woku-muted border border-black/5 dark:border-white/5';
        $toggle = 'text-xs text-woku-muted dark:text-woku-cream/70 hover:text-woku-red';
        $primary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-woku-cream transition';

        $categoryLabels = ['woku_fan' => 'Woku Fans', 'fruit_soda' => 'Fruit Sodas', 'canned_drink' => 'Drinks'];
        $tabs = ['' => 'All', 'woku_fan' => 'Woku Fans', 'fruit_soda' => 'Fruit Sodas', 'canned_drink' => 'Drinks', 'toppings' => 'Toppings'];

        // Every ingredient that can appear in a recipe or be the limiting one
        // for capacity — includes disposables, since every cup uses cup/lid/spoon.
        $allIngredientsForJs = \App\Models\Ingredient::where('is_active', true)
            ->orderBy('ingredient_name')
            ->get(['ingredient_id', 'ingredient_name', 'unit', 'category'])
            ->map(fn ($i) => ['id' => $i->ingredient_id, 'name' => $i->ingredient_name, 'unit' => $i->unit]);

        $ingredientNames = \App\Models\Ingredient::pluck('ingredient_name', 'ingredient_id');

        $itemsForJs = $menuItems->mapWithKeys(fn ($i) => [$i->menu_item_id => [
            'id' => $i->menu_item_id,
            'name' => $i->menu_name,
            'base_price' => (float) $i->base_price,
        ]]);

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
    @endphp

    @include('inventory._tabs')

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 text-sm text-woku-red bg-red-50 rounded-lg px-4 py-2.5">{{ $errors->first() }}</div>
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

        {{-- Menu items --}}
        @foreach ($menuItems->groupBy('category') as $category => $items)
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-2">{{ $categoryLabels[$category] ?? $category }}</p>
            <div class="{{ $card }} overflow-x-auto mb-6">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                            <th class="px-4 py-3 font-medium">Product</th>
                            <th class="px-4 py-3 font-medium text-right">Price</th>
                            <th class="px-4 py-3 font-medium">Can Make</th>
                            <th class="px-4 py-3 font-medium">On the POS</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            @php
                                $cap = $menuCapacity[$item->menu_item_id] ?? ['cups' => null, 'limiting' => null];
                                $cups = $cap['cups'];
                                $limiting = $cap['limiting'];
                            @endphp
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0 {{ $item->is_active ? '' : 'opacity-60' }}">
                                <td class="px-4 py-3 font-medium">{{ $item->menu_name }}</td>
                                <td class="px-4 py-3 text-right text-woku-muted">₱{{ number_format($item->base_price, 2) }}</td>
                                <td class="px-4 py-3">
                                    @if ($cups === null)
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
                                    <button type="button" @click="openPrice({{ $item->menu_item_id }})" class="{{ $toggle }} mr-3">Edit Price</button>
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
                            <th class="px-4 py-3 font-medium text-right">Price</th>
                            <th class="px-4 py-3 font-medium">Can Serve</th>
                            <th class="px-4 py-3 font-medium">On the POS</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($toppings as $topping)
                            @php
                                $cap = $toppingCapacity[$topping->topping_id] ?? ['cups' => null, 'limiting' => null];
                                $servings = $cap['cups'];
                                $limiting = $cap['limiting'];
                            @endphp
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0 {{ $topping->is_active ? '' : 'opacity-60' }}">
                                <td class="px-4 py-3 font-medium">{{ $topping->topping_name }}</td>
                                <td class="px-4 py-3 text-right text-woku-muted">₱{{ number_format($topping->price, 2) }}</td>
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

                <div>
                    <label class="{{ $label }}">Price (₱)</label>
                    <input type="number" step="any" min="0" name="base_price" x-model="price.base_price" required class="{{ $input }}">
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="priceOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Cancel</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-woku-cream transition">Save</button>
                </div>
            </form>
        </div>

        {{-- Add product modal --}}
        <div x-show="addOpen" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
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
                                    <select :name="'recipe[' + index + '][ingredient_id]'" x-model="line.ingredient_id" class="{{ $select }}">
                                        <option value="" class="{{ $option }}">Ingredient&hellip;</option>
                                        <template x-for="ing in ingredients" :key="ing.id">
                                            <option :value="ing.id" x-text="ing.name + ' (' + ing.unit + ')'" class="{{ $option }}"></option>
                                        </template>
                                    </select>
                                    <input type="number" step="any" min="0" placeholder="Qty" :name="'recipe[' + index + '][quantity]'"
                                           x-model="line.quantity" class="{{ $input }}" style="width: 7rem;">
                                    <button type="button" @click="add.recipe.splice(index, 1)" aria-label="Remove ingredient"
                                            class="shrink-0 w-8 h-8 flex items-center justify-center rounded-full text-woku-red hover:bg-red-50">
                                        <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                        <button type="button" @click="add.recipe.push({ ingredient_id: '', quantity: '' })"
                                class="mt-2 text-xs text-woku-muted dark:text-woku-cream/70 hover:text-woku-red">+ Add Ingredient</button>
                        <p class="text-xs text-woku-muted mt-2">
                            How much of each ingredient one cup uses. Canned drinks are 1:1 with their can — pick the can ingredient and quantity 1.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="addOpen = false"
                            class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Cancel</button>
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
                ingredients: @json($allIngredientsForJs),
                priceOpen: @json($modalAgain === 'price'),
                addOpen: @json($modalAgain === 'add'),
                price: @json($priceState),
                add: @json($addState),
                priceUrl: @json($priceUrl),

                get priceAction() {
                    return this.priceUrl.replace('__ID__', this.price.id);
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
</x-app-layout>