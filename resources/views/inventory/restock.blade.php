<x-app-layout>
    <x-slot name="header">Restock</x-slot>

    @php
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

        $categoryLabels = ['raw' => 'Raw', 'condiments' => 'Condiments', 'beverages' => 'Beverages', 'disposables' => 'Disposables'];

        $ingredientsForJs = $ingredients->mapWithKeys(fn ($i) => [$i->ingredient_id => [
            'id' => $i->ingredient_id,
            'name' => $i->ingredient_name,
            'category' => $i->category,
            'unit' => $i->unit,
            'count_unit' => $i->countUnit(),
            'factor' => $i->countUnitFactor(),
        ]]);
    @endphp

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 text-sm rounded-lg border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20 px-4 py-2.5">{{ $errors->first() }}</div>
    @endif

    <div class="mb-5">
        <a href="{{ route('inventory.index') }}" class="text-sm text-woku-muted dark:text-white/70 hover:text-woku-red">&larr; Back to Inventory</a>
    </div>

    <div x-data="restockApp()" class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

        {{-- Entry form --}}
        <form method="POST" action="{{ route('inventory.restock.store') }}" class="{{ $card }} overflow-hidden">
            <div class="px-4 sm:px-5 py-3 border-b border-black/5 dark:border-white/5">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">New Restock Entry</p>
            </div>

            <div class="p-4 sm:p-5 space-y-4">
                @csrf

                <div>
                    <label class="{{ $label }}">Ingredient</label>
                    <select name="ingredient_id" x-model="ingredientId" required class="{{ $select }}">
                        <option value="" class="{{ $option }}">Select ingredient&hellip;</option>
                        @foreach ($ingredients->groupBy('category') as $cat => $group)
                            <optgroup label="{{ $categoryLabels[$cat] ?? $cat }}" class="{{ $option }}">
                                @foreach ($group as $i)
                                    <option value="{{ $i->ingredient_id }}" class="{{ $option }}">
                                        {{ $i->ingredient_name }} &mdash; {{ $fmt($i->current_stock / $i->countUnitFactor()) }} {{ $i->countUnit() }} on hand
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="{{ $label }}" x-text="selected ? 'Quantity (in ' + selected.count_unit + ')' : 'Quantity'"></label>
                    <div class="relative">
                        <input type="number" name="quantity_added" x-model="quantity" required
                               step="1" min="1" inputmode="numeric"
                               class="{{ $input }} pr-14"
                               @keydown="blockNonInteger($event)"
                               @paste="pasteInteger($event)">
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-woku-muted pointer-events-none"
                              x-text="selected ? selected.count_unit : '—'"></span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="{{ $label }}" x-text="'Unit Cost (₱ per ' + (selected ? selected.count_unit : 'unit') + ')'"></label>
                        <input type="number" name="unit_cost" x-model.number="unitCost" min="0" step="any" placeholder="0.00" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Total Cost</label>
                        <div class="h-10 flex items-center px-3 rounded-lg bg-woku-bg dark:bg-white/5 text-sm font-medium"
                             x-text="'₱' + total.toFixed(2)"></div>
                    </div>
                </div>

                <div>
                    <label class="{{ $label }}">Date Purchased</label>
                    <input type="date" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}"
                           max="{{ now()->toDateString() }}" required class="{{ $input }}">
                </div>

                <div x-show="selected && selected.category === 'raw'">
                    <label class="{{ $label }}">Expiry Date (Optional)</label>
                    <input type="date" name="expiry_date" value="{{ old('expiry_date') }}" class="{{ $input }}">
                </div>

                <div>
                    <label class="{{ $label }}">Receipt No. (Optional)</label>
                    <input type="text" name="receipt_no" value="{{ old('receipt_no') }}" maxlength="50" class="{{ $input }}">
                </div>

                <button type="submit"
                        class="w-full h-10 bg-woku-red hover:bg-woku-red-dark text-white font-medium text-sm rounded-lg transition">
                    Record Restock
                </button>
            </div>
        </form>

        {{-- Recent entries --}}
        <div class="lg:col-span-2 {{ $card }} overflow-hidden">
            <div class="px-4 sm:px-5 py-3 border-b border-black/5 dark:border-white/5">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Recent Restocks</p>
            </div>

            <div class="p-4 sm:p-5">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm min-w-[560px]">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-woku-muted bg-woku-band dark:bg-white/[0.06] border-b border-black/[0.08] dark:border-white/5">
                                <th class="px-3 sm:px-4 py-2.5 font-medium rounded-tl-lg">Date</th>
                                <th class="px-3 sm:px-4 py-2.5 font-medium">Ingredient</th>
                                <th class="px-3 sm:px-4 py-2.5 font-medium text-right">Added</th>
                                <th class="px-3 sm:px-4 py-2.5 font-medium text-right">Cost</th>
                                <th class="px-3 sm:px-4 py-2.5 font-medium rounded-tr-lg">By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recent as $r)
                                <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                                    <td class="px-3 sm:px-4 py-2.5 text-woku-muted whitespace-nowrap">{{ $r->transaction_date->format('M j') }}</td>
                                    <td class="px-3 sm:px-4 py-2.5">{{ $r->ingredient?->ingredient_name ?? '—' }}</td>
                                    <td class="px-3 sm:px-4 py-2.5 text-right whitespace-nowrap">
                                        +{{ $fmt($r->quantity) }} {{ $r->unit }}
                                        @if ($r->ingredient && $r->ingredient->stock_unit)
                                            <span class="block text-xs text-woku-muted">
                                                ({{ $fmt($r->quantity / $r->ingredient->countUnitFactor()) }} {{ $r->ingredient->countUnit() }})
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3 sm:px-4 py-2.5 text-right text-woku-muted whitespace-nowrap">₱{{ number_format($r->stockIn?->cost ?? 0, 2) }}</td>
                                    <td class="px-3 sm:px-4 py-2.5 text-woku-muted whitespace-nowrap">{{ $r->user?->name ?? '—' }}</td>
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
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('restockApp', () => ({
                ingredients: @json($ingredientsForJs),
                ingredientId: @json(old('ingredient_id', '')),
                quantity: @json(old('quantity_added', '')),
                unitCost: @json(old('unit_cost', '')),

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
</x-app-layout>