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

        // Canned drinks are counted in cans; the edit modal works from this map
        $countedForJs = $menuItems->filter(fn ($i) => $i->isCounted())->mapWithKeys(fn ($i) => [$i->id => [
            'id' => $i->id,
            'name' => $i->name,
            'quantity_on_hand' => (int) $i->quantity_on_hand,
            'min_stock_threshold' => (int) $i->min_stock_threshold,
        ]]);

        // After a failed save, reopen the modal with what the admin typed
        $reopenModal = old('editing_id') !== null;
        $formState = [
            'id' => old('editing_id') ?: null,
            'name' => $countedForJs[old('editing_id')]['name'] ?? '',
            'quantity_on_hand' => old('quantity_on_hand', 0),
            'original_quantity' => old('original_quantity', 0),
            'min_stock_threshold' => old('min_stock_threshold', 0),
            'reason' => old('reason', ''),
        ];
        $updateUrl = route('products.stock', ['menuItem' => '__ID__']);
    @endphp

    @include('inventory._tabs')

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
            {{ session('status') }}
        </div>
    @endif

    <div x-data="productsApp()">

        {{-- Filters --}}
        <div class="flex gap-2 mb-6 overflow-x-auto pb-1">
            @foreach ($tabs as $key => $tabLabel)
                <a href="{{ route('products.index', array_filter(['category' => $key])) }}"
                   class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition {{ ($filter ?? '') === $key ? $pillOn : $pillOff }}">
                    {{ $tabLabel }}
                </a>
            @endforeach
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
        <div x-show="open" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @click.self="open = false" @keydown.escape.window="open = false">
            <form method="POST" :action="formAction" class="{{ $modal }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="editing_id" :value="form.id ?? ''">
                <input type="hidden" name="original_quantity" :value="form.original_quantity">

                <h3 class="font-semibold mb-1" x-text="form.name"></h3>
                <p class="text-sm text-woku-muted mb-4">Canned drinks are counted in cans.</p>

                @if ($errors->any())
                    <p class="mb-3 text-sm text-woku-red bg-red-50 rounded-lg px-3 py-2">{{ $errors->first() }}</p>
                @endif

                <div class="space-y-3">
                    <div>
                        <label class="{{ $label }}">Cans on hand</label>
                        <input type="number" step="1" min="0" name="quantity_on_hand" x-model="form.quantity_on_hand" required class="{{ $input }}">
                    </div>

                    <div>
                        <label class="{{ $label }}">Low-stock threshold</label>
                        <input type="number" step="1" min="0" name="min_stock_threshold" x-model="form.min_stock_threshold" required class="{{ $input }}">
                    </div>

                    <div x-show="quantityEdited">
                        <label class="{{ $label }}">Reason for changing the count</label>
                        <input type="text" name="reason" x-model="form.reason" maxlength="255" :required="quantityEdited"
                               placeholder="e.g. Physical count, damaged cans" class="{{ $input }}">
                    </div>
                </div>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" @click="open = false"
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
                products: @json($countedForJs),
                open: @json($reopenModal),
                form: @json($formState),
                updateUrl: @json($updateUrl),

                get formAction() {
                    return this.updateUrl.replace('__ID__', this.form.id);
                },

                // A reason is required once the can count is changed
                get quantityEdited() {
                    return Number(this.form.quantity_on_hand) !== Number(this.form.original_quantity);
                },

                openEdit(id) {
                    const p = this.products[id];
                    this.form = {
                        id: p.id, name: p.name,
                        quantity_on_hand: p.quantity_on_hand, original_quantity: p.quantity_on_hand,
                        min_stock_threshold: p.min_stock_threshold, reason: '',
                    };
                    this.open = true;
                },
            }));
        });
    </script>
</x-app-layout>
