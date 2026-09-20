<x-app-layout>
    <x-slot name="header">Inventory</x-slot>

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
        // The modal must be opaque, unlike the translucent cards behind it
        $modal = 'bg-white dark:bg-woku-black rounded-2xl border border-black/5 dark:border-white/10 shadow-xl '
               . 'w-full max-w-lg p-5 max-h-[90vh] overflow-y-auto';
        $pillOn = 'bg-woku-red text-woku-cream';
        $pillOff = 'bg-white dark:bg-woku-black/40 text-woku-muted border border-black/5 dark:border-white/5';

        $tabs = ['' => 'All', 'condiment' => 'Condiments', 'raw' => 'Raw', 'disposable' => 'Disposables'];

        // Precomputed here because Blade's JSON directive can't take an inline array literal
        $ingredientsForJs = $ingredients->mapWithKeys(fn ($i) => [$i->id => [
            'id' => $i->id,
            'name' => $i->name,
            'category' => $i->category,
            'unit' => $i->unit,
            'quantity_on_hand' => (float) $i->quantity_on_hand,
            'min_stock_threshold' => (float) $i->min_stock_threshold,
            'cost_per_unit' => (float) $i->cost_per_unit,
            'expiration_date' => $i->expiration_date?->format('Y-m-d') ?? '',
        ]]);

        // After a failed save, reopen the modal with what the admin typed
        $reopenModal = old('name') !== null;
        $formState = [
            'id' => old('editing_id') ?: null,
            'name' => old('name', ''),
            'category' => old('category', 'condiment'),
            'unit' => old('unit', 'pc'),
            'quantity_on_hand' => old('quantity_on_hand', 0),
            'original_quantity' => old('original_quantity', 0),
            'min_stock_threshold' => old('min_stock_threshold', 0),
            'cost_per_unit' => old('cost_per_unit', 0),
            'expiration_date' => old('expiration_date', ''),
            'adjustment_reason' => old('adjustment_reason', ''),
        ];

        $storeUrl = route('inventory.store');
        $updateUrl = route('inventory.update', ['ingredient' => '__ID__']);
    @endphp

    @include('inventory._tabs')

    @if (session('status'))
        <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg px-4 py-2.5">
            {{ session('status') }}
        </div>
    @endif

    <div x-data="inventoryApp()">

        {{-- Toolbar: filters on the left, actions on the right --}}
        <style>
            .inv-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem 2rem; margin-bottom: 1.5rem; }
            .inv-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; }
            .inv-actions { display: flex; align-items: center; gap: 0.75rem; }
            .inv-divider { width: 1px; height: 1.5rem; margin: 0 0.75rem; background: currentColor; opacity: 0.15; }
            .inv-label { margin-right: 0.25rem; }
            /* Toggle chips: a checkbox + label, so they read as "switch this filter on/off" and not as stray text */
            .inv-chip { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.375rem 0.875rem; border-radius: 9999px;
                        font-size: 0.875rem; font-weight: 500; white-space: nowrap; transition: background-color .15s, color .15s; }
            .inv-check { width: 1rem; height: 1rem; border-radius: 0.25rem; border: 1.5px solid currentColor; opacity: 0.55;
                         display: inline-flex; align-items: center; justify-content: center; }
            .inv-chip.is-on { color: #E1382D; border-color: rgba(225, 56, 45, 0.45); background: rgba(225, 56, 45, 0.08); }
            .inv-chip.is-on .inv-check { background: #E1382D; border-color: #E1382D; color: #fff; opacity: 1; }
        </style>

        <div class="inv-toolbar">
            <div class="inv-filters">
                @foreach ($tabs as $key => $tabLabel)
                    <a href="{{ route('inventory.index', array_filter(['category' => $key, 'archived' => $showArchived ? 1 : null, 'stock' => $lowOnly ? 'low' : null])) }}"
                       class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition {{ ($category ?? '') === $key ? $pillOn : $pillOff }}">
                        {{ $tabLabel }}
                    </a>
                @endforeach

                <span class="inv-divider" aria-hidden="true"></span>

                <span class="inv-label text-xs font-medium text-woku-muted uppercase tracking-wide">Show</span>

                <a href="{{ route('inventory.index', array_filter(['category' => $category, 'archived' => $showArchived ? 1 : null, 'stock' => $lowOnly ? null : 'low'])) }}"
                   aria-pressed="{{ $lowOnly ? 'true' : 'false' }}"
                   class="inv-chip border border-black/10 dark:border-white/10 text-woku-muted hover:text-woku-red {{ $lowOnly ? 'is-on' : '' }}">
                    <span class="inv-check">@if ($lowOnly)<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7"/></svg>@endif</span>
                    Low Stock Only
                </a>

                <a href="{{ route('inventory.index', array_filter(['category' => $category, 'archived' => $showArchived ? null : 1, 'stock' => $lowOnly ? 'low' : null])) }}"
                   aria-pressed="{{ $showArchived ? 'true' : 'false' }}"
                   class="inv-chip border border-black/10 dark:border-white/10 text-woku-muted hover:text-woku-red {{ $showArchived ? 'is-on' : '' }}">
                    <span class="inv-check">@if ($showArchived)<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7"/></svg>@endif</span>
                    Archived
                </a>
            </div>

            {{-- Record Restock is the main action here; Add Ingredient is the secondary one --}}
            <div class="inv-actions">
                <button type="button" @click="openAdd()"
                        class="px-4 py-2 rounded-lg text-sm font-medium border border-black/10 dark:border-white/10 text-woku-muted hover:text-woku-red">
                    + Add Ingredient
                </button>
                <a href="{{ route('inventory.restock') }}"
                   class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-woku-cream transition">
                    Record Restock
                </a>
            </div>
        </div>

        {{-- Ingredient table --}}
        <div class="{{ $card }} overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                        <th class="px-4 py-3 font-medium">Ingredient</th>
                        <th class="px-4 py-3 font-medium">Category</th>
                        <th class="px-4 py-3 font-medium text-right">On hand</th>
                        <th class="px-4 py-3 font-medium text-right">Min</th>
                        <th class="px-4 py-3 font-medium">Expiry</th>
                        <th class="px-4 py-3 font-medium text-right">Cost / unit</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ingredients as $i)
                        @php
                            $out = (float) $i->quantity_on_hand <= 0;
                            $low = ! $out && $i->isLowStock();
                            $expired = (bool) $i->expiration_date?->lt(today());
                            $expiringSoon = ! $expired && (bool) $i->expiration_date?->lte(today()->addDays(3));
                        @endphp
                        <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                            <td class="px-4 py-3">
                                <span class="font-medium">{{ $i->name }}</span>
                                @if ($out)
                                    <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-red-50 text-woku-red">Out of stock</span>
                                @elseif ($low)
                                    <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-amber-50 text-amber-700">Low</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-woku-muted">{{ $tabs[$i->category] }}</td>
                            <td class="px-4 py-3 text-right">{{ $fmt($i->quantity_on_hand) }} {{ $i->unit }}</td>
                            <td class="px-4 py-3 text-right text-woku-muted">{{ $fmt($i->min_stock_threshold) }}</td>
                            <td class="px-4 py-3 text-woku-muted">
                                @if ($i->expiration_date)
                                    {{ $i->expiration_date->format('M j, Y') }}
                                    @if ($expired)
                                        <span class="ml-1 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-red-50 text-woku-red">Expired</span>
                                    @elseif ($expiringSoon)
                                        <span class="ml-1 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-amber-50 text-amber-700">Soon</span>
                                    @endif
                                @else
                                    &mdash;
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right text-woku-muted">₱{{ number_format($i->cost_per_unit, 2) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if ($showArchived)
                                    <form method="POST" action="{{ route('inventory.unarchive', $i) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs text-woku-muted hover:text-woku-red">Restore</button>
                                    </form>
                                @else
                                    <button type="button" @click="openEdit({{ $i->id }})" class="text-xs text-woku-muted hover:text-woku-red mr-3">Edit</button>
                                    <form method="POST" action="{{ route('inventory.archive', $i) }}" class="inline"
                                          onsubmit="return confirm('Archive this ingredient?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs text-woku-muted hover:text-woku-red">Archive</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-woku-muted">No ingredients in this view.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Canned drinks running low (low-stock view only) --}}
        @if ($lowOnly && $lowProducts->isNotEmpty())
            <div class="{{ $card }} p-5 mt-5">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Drinks Running Low</p>
                    <a href="{{ route('products.index', ['category' => 'canned_drink']) }}" class="text-xs text-woku-muted hover:text-woku-red">Open Products</a>
                </div>
                <div class="space-y-2 text-sm">
                    @foreach ($lowProducts as $drink)
                        <div class="flex justify-between gap-3">
                            <span class="font-medium">{{ $drink->name }}</span>
                            <span class="{{ $drink->quantity_on_hand === 0 ? 'text-woku-red' : 'text-amber-600' }}">
                                {{ number_format($drink->quantity_on_hand) }} {{ $drink->quantity_on_hand === 1 ? 'can' : 'cans' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Recent movements --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mt-5">
            <div class="{{ $card }} p-5">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-3">Recent restocks</p>
                <div class="space-y-2 text-sm">
                    @forelse ($replenishments as $r)
                        <div class="flex justify-between gap-3">
                            <span>
                                {{ $r->ingredient->name }}
                                <span class="text-woku-muted">+{{ $fmt($r->quantity_added) }} {{ $r->ingredient->unit }}</span>
                            </span>
                            <span class="text-xs text-woku-muted whitespace-nowrap">{{ $r->entry_date->format('M j') }} &middot; {{ $r->staff->name }}</span>
                        </div>
                    @empty
                        <p class="text-woku-muted">Nothing yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="{{ $card }} p-5">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-3">Recent stock corrections</p>
                <div class="space-y-2 text-sm">
                    @forelse ($adjustments as $a)
                        <div>
                            <div class="flex justify-between gap-3">
                                <span>
                                    {{ $a->ingredient->name }}
                                    <span class="text-woku-muted">{{ $fmt($a->quantity_before) }} &rarr; {{ $fmt($a->quantity_after) }} {{ $a->ingredient->unit }}</span>
                                </span>
                                <span class="text-xs text-woku-muted whitespace-nowrap">{{ $a->created_at->format('M j, g:i A') }} &middot; {{ $a->staff->name }}</span>
                            </div>
                            <p class="text-xs text-woku-muted">{{ $a->reason }}</p>
                        </div>
                    @empty
                        <p class="text-woku-muted">Nothing yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Add / edit modal --}}
        <div x-show="open" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @click.self="open = false" @keydown.escape.window="open = false">
            <form method="POST" :action="formAction" class="{{ $modal }}">
                @csrf
                <input type="hidden" name="editing_id" :value="form.id ?? ''">
                <template x-if="form.id">
                    <div>
                        <input type="hidden" name="_method" value="PUT">
                        <input type="hidden" name="original_quantity" :value="form.original_quantity">
                    </div>
                </template>

                <h3 class="font-semibold mb-4" x-text="form.id ? 'Edit Ingredient' : 'Add Ingredient'"></h3>

                @if ($errors->any())
                    <p class="mb-3 text-sm text-woku-red bg-red-50 rounded-lg px-3 py-2">{{ $errors->first() }}</p>
                @endif

                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="{{ $label }}">Name</label>
                        <input type="text" name="name" x-model="form.name" required class="{{ $input }}">
                    </div>

                    <div>
                        <label class="{{ $label }}">Category</label>
                        <select name="category" x-model="form.category" class="{{ $select }}">
                            <option value="condiment" class="{{ $option }}">Condiment</option>
                            <option value="raw" class="{{ $option }}">Raw</option>
                            <option value="disposable" class="{{ $option }}">Disposable</option>
                        </select>
                    </div>

                    <div>
                        <label class="{{ $label }}">Unit</label>
                        <select name="unit" x-model="form.unit" class="{{ $select }}">
                            @foreach (['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack'] as $unit)
                                <option value="{{ $unit }}" class="{{ $option }}">{{ $unit }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="{{ $label }}" x-text="form.id ? 'Quantity on hand' : 'Opening stock'"></label>
                        <input type="number" step="0.01" min="0" name="quantity_on_hand" x-model="form.quantity_on_hand" required class="{{ $input }}">
                    </div>

                    <div>
                        <label class="{{ $label }}">Low-stock threshold</label>
                        <input type="number" step="0.01" min="0" name="min_stock_threshold" x-model="form.min_stock_threshold" required class="{{ $input }}">
                    </div>

                    <div>
                        <label class="{{ $label }}">Cost per unit (₱)</label>
                        <input type="number" step="0.01" min="0" name="cost_per_unit" x-model="form.cost_per_unit" class="{{ $input }}">
                    </div>

                    <div x-show="form.category === 'raw'">
                        <label class="{{ $label }}">Expiration date</label>
                        <input type="date" name="expiration_date" x-model="form.expiration_date" :disabled="form.category !== 'raw'" class="{{ $input }}">
                    </div>

                    <div class="col-span-2" x-show="quantityEdited">
                        <label class="{{ $label }}">Reason for changing stock</label>
                        <input type="text" name="adjustment_reason" x-model="form.adjustment_reason" maxlength="255"
                               :required="quantityEdited" placeholder="e.g. Physical count, spoilage, spill"
                               class="{{ $input }}">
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
            Alpine.data('inventoryApp', () => ({
                ingredients: @json($ingredientsForJs),
                open: @json($reopenModal),
                form: @json($formState),
                storeUrl: @json($storeUrl),
                updateUrl: @json($updateUrl),

                get formAction() {
                    return this.form.id ? this.updateUrl.replace('__ID__', this.form.id) : this.storeUrl;
                },

                // True once the admin changes the quantity in the edit modal; then a reason is required
                get quantityEdited() {
                    return !!this.form.id
                        && Number(this.form.quantity_on_hand) !== Number(this.form.original_quantity);
                },

                openAdd() {
                    this.form = {
                        id: null, name: '', category: 'condiment', unit: 'pc',
                        quantity_on_hand: 0, original_quantity: 0, min_stock_threshold: 0,
                        cost_per_unit: 0, expiration_date: '', adjustment_reason: '',
                    };
                    this.open = true;
                },

                openEdit(id) {
                    const i = this.ingredients[id];
                    this.form = {
                        id: i.id, name: i.name, category: i.category, unit: i.unit,
                        quantity_on_hand: i.quantity_on_hand, original_quantity: i.quantity_on_hand,
                        min_stock_threshold: i.min_stock_threshold, cost_per_unit: i.cost_per_unit,
                        expiration_date: i.expiration_date, adjustment_reason: '',
                    };
                    this.open = true;
                },
            }));
        });
    </script>
</x-app-layout>