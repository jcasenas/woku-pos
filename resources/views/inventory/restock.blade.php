<x-app-layout>
    <x-slot name="header">Restock</x-slot>

    @php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');

        $input = 'w-full rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black/60 '
               . 'text-woku-ink dark:text-woku-cream placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        // Selects get a solid background + dark color scheme so the native dropdown list
        // renders black in dark mode (a translucent background shows up gray).
        $select = 'w-full rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black '
                . 'text-woku-ink dark:text-woku-cream text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-black dark:text-woku-cream';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5';

        $categoryLabels = ['condiment' => 'Condiments', 'raw' => 'Raw', 'disposable' => 'Disposables'];

        $ingredientsForJs = $ingredients->mapWithKeys(fn ($i) => [$i->id => [
            'unit' => $i->unit,
            'category' => $i->category,
        ]]);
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

    <div x-data="restockApp()" class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

        {{-- Entry form --}}
        <form method="POST" action="{{ route('inventory.restock.store') }}" class="{{ $card }} p-5 space-y-4">
            @csrf

            <div>
                <label class="{{ $label }}">Ingredient</label>
                <select name="ingredient_id" x-model="ingredientId" required class="{{ $select }}">
                    <option value="" class="{{ $option }}">Select ingredient&hellip;</option>
                    @foreach ($ingredients->groupBy('category') as $cat => $group)
                        <optgroup label="{{ $categoryLabels[$cat] }}" class="{{ $option }}">
                            @foreach ($group as $i)
                                <option value="{{ $i->id }}" class="{{ $option }}">{{ $i->name }} &mdash; {{ $fmt($i->quantity_on_hand) }} {{ $i->unit }} on hand</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $label }}">
                    Quantity added <span x-show="selected" x-text="selected ? '(' + selected.unit + ')' : ''"></span>
                </label>
                <input type="number" step="0.01" min="0.01" name="quantity_added" value="{{ old('quantity_added') }}" required class="{{ $input }}">
            </div>

            <div>
                <label class="{{ $label }}">Total cost (₱) &mdash; optional</label>
                <input type="number" step="0.01" min="0" name="cost" value="{{ old('cost') }}" class="{{ $input }}">
            </div>

            <div>
                <label class="{{ $label }}">Date purchased</label>
                <input type="date" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}"
                       max="{{ now()->toDateString() }}" required class="{{ $input }}">
            </div>

            <div x-show="selected && selected.category === 'raw'">
                <label class="{{ $label }}">New expiration date &mdash; optional</label>
                <input type="date" name="expiration_date" value="{{ old('expiration_date') }}" class="{{ $input }}">
            </div>

            <div>
                <label class="{{ $label }}">Notes &mdash; optional</label>
                <input type="text" name="notes" value="{{ old('notes') }}" maxlength="255" class="{{ $input }}">
            </div>

            <button type="submit"
                    class="w-full bg-woku-red hover:bg-woku-red-dark text-woku-cream font-medium text-sm rounded-lg py-2.5 transition">
                Record Restock
            </button>
        </form>

        {{-- Recent entries --}}
        <div class="lg:col-span-2 {{ $card }} p-5">
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-3">
                {{ auth()->user()->isCashier() ? 'Your recent entries' : 'Recent entries' }}
            </p>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                            <th class="py-2 pr-4 font-medium">Date</th>
                            <th class="py-2 pr-4 font-medium">Ingredient</th>
                            <th class="py-2 pr-4 font-medium text-right">Added</th>
                            <th class="py-2 pr-4 font-medium text-right">Cost</th>
                            @unless (auth()->user()->isCashier())
                                <th class="py-2 font-medium">By</th>
                            @endunless
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recent as $r)
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                                <td class="py-2 pr-4 text-woku-muted">{{ $r->entry_date->format('M j') }}</td>
                                <td class="py-2 pr-4">{{ $r->ingredient->name }}</td>
                                <td class="py-2 pr-4 text-right">+{{ $fmt($r->quantity_added) }} {{ $r->ingredient->unit }}</td>
                                <td class="py-2 pr-4 text-right text-woku-muted">₱{{ number_format($r->cost, 2) }}</td>
                                @unless (auth()->user()->isCashier())
                                    <td class="py-2 text-woku-muted">{{ $r->staff->name }}</td>
                                @endunless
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
                ingredients: @json($ingredientsForJs),
                ingredientId: @json(old('ingredient_id', '')),

                get selected() {
                    return this.ingredients[this.ingredientId] ?? null;
                },
            }));
        });
    </script>
</x-app-layout>
