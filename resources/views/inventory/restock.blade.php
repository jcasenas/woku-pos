<x-app-layout>
    <x-slot name="header">Restock</x-slot>

    @php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');

        $input = 'w-full h-10 rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black/60 '
               . 'text-woku-ink dark:text-woku-cream placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black '
                . 'text-woku-ink dark:text-woku-cream text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-black dark:text-woku-cream';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5';

        $categoryLabels = ['condiment' => 'Condiments', 'raw' => 'Raw', 'disposable' => 'Disposables'];

        // Keyed like the select's values: "ingredient:12" / "product:3".
        // units = what the item can be restocked in, with how many of its own unit each is worth.
        $itemsForJs = $ingredients->mapWithKeys(fn ($i) => ['ingredient:'.$i->id => [
            'kind' => 'ingredient',
            'base' => $i->unit,
            'category' => $i->category,
            'units' => \App\Services\StockUnits::optionsFor($i->unit),
        ]])->union($products->mapWithKeys(fn ($p) => ['product:'.$p->id => [
            'kind' => 'product',
            'base' => 'can',
            'category' => 'canned_drink',
            'units' => ['can' => 1],
        ]]));
    @endphp

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 text-sm text-woku-red bg-red-50 rounded-lg px-4 py-2.5">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mb-5">
        <a href="{{ route('inventory.index') }}" class="text-sm text-woku-muted hover:text-woku-red">&larr; Back to Inventory</a>
    </div>

    <div x-data="restockApp()" class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

        {{-- Entry form --}}
        <form method="POST" action="{{ route('inventory.restock.store') }}" class="{{ $card }} p-5 space-y-4">
            @csrf

            <div>
                <label class="{{ $label }}">Item</label>
                <select name="stock_item" x-model="stockItem" required class="{{ $select }}">
                    <option value="" class="{{ $option }}">Select item&hellip;</option>
                    @foreach ($ingredients->groupBy('category') as $cat => $group)
                        <optgroup label="{{ $categoryLabels[$cat] }}" class="{{ $option }}">
                            @foreach ($group as $i)
                                <option value="ingredient:{{ $i->id }}" class="{{ $option }}">{{ $i->name }} &mdash; {{ $fmt($i->quantity_on_hand) }} {{ $i->unit }} on hand</option>
                            @endforeach
                        </optgroup>
                    @endforeach

                    @if ($products->isNotEmpty())
                        <optgroup label="Canned Drinks" class="{{ $option }}">
                            @foreach ($products as $p)
                                <option value="product:{{ $p->id }}" class="{{ $option }}">{{ $p->name }} &mdash; {{ number_format($p->quantity_on_hand) }} cans on hand</option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="{{ $label }}">Quantity</label>
                    {{-- step="any" so every number is accepted; cans must be whole numbers, so they get step 1 from 1 --}}
                    <input type="number" name="quantity_added" x-model.number="quantity" required
                           :step="isProduct ? 1 : 'any'" :min="isProduct ? 1 : 0.01" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $label }}">Unit</label>
                    <select name="unit" x-model="unit" class="{{ $select }}" :disabled="!selected">
                        <template x-for="u in unitOptions" :key="u">
                            <option :value="u" x-text="u" class="{{ $option }}"></option>
                        </template>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="{{ $label }}" x-text="'Unit Cost (₱ per ' + (unit || 'unit') + ')'"></label>
                    <input type="number" name="unit_cost" x-model.number="unitCost" min="0" step="any" placeholder="0.00" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $label }}">Total Cost</label>
                    <div class="h-10 flex items-center px-3 rounded-lg bg-woku-sand dark:bg-white/5 text-sm font-medium"
                         x-text="'₱' + total.toFixed(2)"></div>
                </div>
            </div>

            <p class="text-xs text-woku-muted -mt-2" x-show="conversion" x-text="conversion"></p>

            <div>
                <label class="{{ $label }}">Date Purchased</label>
                <input type="date" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}"
                       max="{{ now()->toDateString() }}" required class="{{ $input }}">
            </div>

            <div x-show="selected && selected.category === 'raw'">
                <label class="{{ $label }}">Expiration Date (Optional)</label>
                <input type="date" name="expiration_date" value="{{ old('expiration_date') }}" class="{{ $input }}">
            </div>

            <div>
                <label class="{{ $label }}">Notes (Optional)</label>
                <input type="text" name="notes" value="{{ old('notes') }}" maxlength="255" class="{{ $input }}">
            </div>

            <button type="submit"
                    class="w-full h-10 bg-woku-red hover:bg-woku-red-dark text-woku-cream font-medium text-sm rounded-lg transition">
                Record Restock
            </button>
        </form>

        {{-- Recent entries --}}
        <div class="lg:col-span-2 {{ $card }} p-5">
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-3">Recent Entries</p>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                            <th class="py-2 pr-4 font-medium">Date</th>
                            <th class="py-2 pr-4 font-medium">Item</th>
                            <th class="py-2 pr-4 font-medium text-right">Added</th>
                            <th class="py-2 pr-4 font-medium text-right">Cost</th>
                            <th class="py-2 font-medium">By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recent as $r)
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                                <td class="py-2 pr-4 text-woku-muted">{{ $r->date->format('M j') }}</td>
                                <td class="py-2 pr-4">{{ $r->name }}</td>
                                <td class="py-2 pr-4 text-right">+{{ $fmt($r->added) }} {{ $r->unit }}</td>
                                <td class="py-2 pr-4 text-right text-woku-muted">₱{{ number_format($r->cost, 2) }}</td>
                                <td class="py-2 text-woku-muted">{{ $r->by }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-woku-muted">No entries yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('restockApp', () => ({
                items: @json($itemsForJs),
                stockItem: @json(old('stock_item', '')),
                unit: @json(old('unit', '')),
                quantity: @json(old('quantity_added', '')),
                unitCost: @json(old('unit_cost', '')),

                init() {
                    // Picking a different item starts over on that item's own unit
                    this.$watch('stockItem', () => {
                        this.unit = this.selected ? this.selected.base : '';
                    });
                    if (this.selected && !this.unit) this.unit = this.selected.base;
                },

                get selected() {
                    return this.items[this.stockItem] ?? null;
                },
                get isProduct() {
                    return !!this.selected && this.selected.kind === 'product';
                },
                get unitOptions() {
                    return this.selected ? Object.keys(this.selected.units) : [];
                },
                // Total cost = unit cost x quantity (the server works it out again when saving)
                get total() {
                    return (Number(this.quantity) || 0) * (Number(this.unitCost) || 0);
                },
                // e.g. "= 5,000 g will be added to stock" when restocking in kg
                get conversion() {
                    if (!this.selected || !this.unit || this.unit === this.selected.base) return '';
                    const added = (Number(this.quantity) || 0) * (this.selected.units[this.unit] ?? 1);
                    return '= ' + added.toLocaleString(undefined, { maximumFractionDigits: 2 }) + ' ' + this.selected.base + ' will be added to stock';
                },
            }));
        });
    </script>
</x-app-layout>
