<x-app-layout>
    <x-slot name="header">Inventory</x-slot>

    @php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');

        $input = 'w-full rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark '
                . 'text-woku-ink dark:text-white text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-surface-dark dark:text-white';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';
        $modal = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/10 shadow-xl '
               . 'w-full max-w-lg p-4 sm:p-5 max-h-[90vh] overflow-y-auto';
        $pillOn = 'bg-woku-red text-white';
        $pillOff = 'bg-white dark:bg-woku-surface-dark text-woku-muted border border-black/5 dark:border-white/5';

        $tabs = ['' => 'All', 'condiments' => 'Condiments', 'raw' => 'Raw', 'disposables' => 'Disposables'];
        $units = ['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack', 'bundle'];

        $stockParam = $stockParam ?? null;

        $ingredientsForJs = $ingredients->mapWithKeys(fn ($i) => [$i->ingredient_id => [
            'id' => $i->ingredient_id,
            'name' => $i->ingredient_name,
            'category' => $i->category,
            'unit' => $i->unit,
            'stock_unit' => $i->stock_unit,
            'stock_unit_factor' => (float) $i->stock_unit_factor,
            'current_stock' => (float) $i->current_stock,
            'stock_threshold' => (float) $i->stock_threshold,
        ]]);

        // Search catalog: only id and lowercase name. Kept as a flat list
        // so the Alpine filter can walk it cheaply.
        $searchCatalog = $ingredients->map(fn ($i) => [
            'id' => $i->ingredient_id,
            'name' => strtolower($i->ingredient_name),
        ])->values();

        $expiryWarnings = $ingredients
            ->where('category', 'raw')
            ->mapWithKeys(function ($i) {
                $days = $i->daysUntilExpiry();
                if (is_null($days) || $days > \App\Services\DashboardService::EXPIRY_WARNING_DAYS) {
                    return [];
                }
                return [$i->ingredient_id => $days];
            });

        $reopenModal = old('ingredient_name') !== null;
        $formState = [
            'id' => old('editing_id') ?: null,
            'name' => old('ingredient_name', ''),
            'category' => old('category', 'raw'),
            'unit' => old('unit', 'pc'),
            'stock_unit' => old('stock_unit', ''),
            'stock_unit_factor' => old('stock_unit_factor', 1),
            'current_stock' => old('current_stock', 0),
            'original_quantity' => old('original_quantity', 0),
            'stock_threshold' => old('stock_threshold', 0),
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

        <style>
            .inv-toolbar { display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1.5rem; }
            @media (min-width: 640px) {
                .inv-toolbar { flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem 2rem; }
            }
            .inv-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; }
            .inv-actions { display: flex; align-items: center; gap: 0.75rem; }
            .inv-divider { width: 1px; height: 1.5rem; margin: 0 0.75rem; background: currentColor; opacity: 0.15; display: none; }
            @media (min-width: 640px) {
                .inv-divider { display: block; }
            }
            .inv-label { margin-right: 0.25rem; }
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
                    <a href="{{ route('inventory.index', array_filter(['category' => $key, 'archived' => $showArchived ? 1 : null, 'stock' => $stockParam])) }}"
                       class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition {{ ($category ?? '') === $key ? $pillOn : $pillOff }}">
                        {{ $tabLabel }}
                    </a>
                @endforeach

                <span class="inv-divider" aria-hidden="true"></span>

                <span class="inv-label text-xs font-medium text-woku-muted uppercase tracking-wide">Show</span>

                <a href="{{ route('inventory.index', array_filter(['category' => $category, 'archived' => $showArchived ? 1 : null, 'stock' => $lowOnly ? null : 'low'])) }}"
                   aria-pressed="{{ $lowOnly ? 'true' : 'false' }}"
                   class="inv-chip border border-black/25 dark:border-white/30 text-woku-muted dark:text-white/70 hover:text-woku-red {{ $lowOnly ? 'is-on' : '' }}">
                    <span class="inv-check">@if ($lowOnly)<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7"/></svg>@endif</span>
                    Low Stock
                </a>

                <a href="{{ route('inventory.index', array_filter(['category' => $category, 'archived' => $showArchived ? 1 : null, 'stock' => $expiringOnly ? null : 'expiring'])) }}"
                   aria-pressed="{{ $expiringOnly ? 'true' : 'false' }}"
                   class="inv-chip border border-black/25 dark:border-white/30 text-woku-muted dark:text-white/70 hover:text-woku-red {{ $expiringOnly ? 'is-on' : '' }}">
                    <span class="inv-check">@if ($expiringOnly)<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7"/></svg>@endif</span>
                    Near Expiry
                </a>

                <a href="{{ route('inventory.index', array_filter(['category' => $category, 'archived' => $showArchived ? null : 1, 'stock' => $stockParam])) }}"
                   aria-pressed="{{ $showArchived ? 'true' : 'false' }}"
                   class="inv-chip border border-black/25 dark:border-white/30 text-woku-muted dark:text-white/70 hover:text-woku-red {{ $showArchived ? 'is-on' : '' }}">
                    <span class="inv-check">@if ($showArchived)<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7"/></svg>@endif</span>
                    Archived
                </a>
            </div>

            <div class="inv-actions">
                <button type="button" @click="openAdd()"
                        class="px-4 py-2 rounded-lg text-sm font-medium border border-black/25 dark:border-white/30 text-woku-muted dark:text-white/70 hover:text-woku-red">
                    + Add Ingredient
                </button>
                <a href="{{ route('inventory.restock') }}"
                   class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">
                    Restock
                </a>
            </div>
        </div>

        {{-- Recent activity --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
            <div class="{{ $card }} p-4 sm:p-5">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-3">Recent restocks</p>
                <div class="space-y-2 text-sm">
                    @forelse ($recentRestocks as $t)
                        <div class="flex flex-wrap justify-between gap-x-3 gap-y-1">
                            <span class="min-w-0">
                                {{ $t->ingredient?->ingredient_name ?? '—' }}
                                <span class="text-woku-muted">+{{ $fmt($t->quantity) }} {{ $t->unit }}</span>
                            </span>
                            <span class="text-xs text-woku-muted whitespace-nowrap">
                                {{ $t->transaction_date->format('M j') }} &middot; {{ $t->user?->name ?? '—' }}
                            </span>
                        </div>
                    @empty
                        <p class="text-woku-muted">Nothing yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="{{ $card }} p-4 sm:p-5">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-3">Recent stock counts</p>
                <div class="space-y-2 text-sm">
                    @forelse ($recentCounts as $t)
                        @php $c = $t->stockCount; @endphp
                        <div>
                            <div class="flex flex-wrap justify-between gap-x-3 gap-y-1">
                                <span class="min-w-0">
                                    {{ $t->ingredient?->ingredient_name ?? '—' }}
                                    @if ($c)
                                        <span class="text-woku-muted">
                                            {{ $fmt($c->system_est_quantity) }} &rarr; {{ $fmt($c->counted_quantity) }} {{ $t->unit }}
                                        </span>
                                    @endif
                                </span>
                                <span class="text-xs text-woku-muted whitespace-nowrap">
                                    {{ $t->created_at->format('M j, g:i A') }} &middot; {{ $t->user?->name ?? '—' }}
                                </span>
                            </div>
                            @if ($c && $c->remarks)
                                <p class="text-xs text-woku-muted">{{ $c->remarks }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-woku-muted">Nothing yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Search --}}
        <div class="mb-4">
            <div class="relative max-w-md">
                <svg viewBox="0 0 24 24" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-woku-muted pointer-events-none"
                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>
                </svg>
                <input type="text" x-model="query" placeholder="Search ingredients&hellip;"
                    autocomplete="off" autocorrect="off" spellcheck="false"
                    class="{{ $input }} pl-9 pr-10 h-10">
                <button type="button" x-show="query !== ''" x-cloak
                        @click="query = ''"
                        class="absolute top-1/2 -translate-y-1/2 flex items-center justify-center w-6 h-6 rounded-full text-woku-muted hover:text-woku-red"
                        style="right: 0.5rem;"
                        title="Clear search" aria-label="Clear search">
                    <svg viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                        <path d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="{{ $card }} overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                        <th class="px-4 py-3 font-medium">Ingredient</th>
                        <th class="px-4 py-3 font-medium hidden md:table-cell">Category</th>
                        <th class="px-4 py-3 font-medium text-right">On hand</th>
                        <th class="px-4 py-3 font-medium text-right hidden sm:table-cell">Min</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ingredients as $i)
                        @php
                            $out = (float) $i->current_stock <= 0;
                            $low = ! $out && $i->isLowStock();
                            $daysToExpiry = $expiryWarnings[$i->ingredient_id] ?? null;
                        @endphp
                        <tr class="border-b border-black/5 dark:border-white/5 last:border-0"
                            x-show="matches({{ $i->ingredient_id }})">
                            <td class="px-4 py-3">
                                <span class="font-medium">{{ $i->ingredient_name }}</span>
                                @if ($out)
                                    <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-red-50 text-woku-red">Out of stock</span>
                                @elseif ($low)
                                    <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-amber-50 text-amber-700">Low</span>
                                @endif
                                @if (! is_null($daysToExpiry))
                                    @if ($daysToExpiry < 0)
                                        <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-red-50 text-woku-red">Expired</span>
                                    @elseif ($daysToExpiry === 0)
                                        <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-amber-50 text-amber-700">Expires today</span>
                                    @else
                                        <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-amber-50 text-amber-700">{{ $daysToExpiry }}d to expiry</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-4 py-3 text-woku-muted hidden md:table-cell">{{ $tabs[$i->category] ?? $i->category }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ $fmt($i->current_stock) }} {{ $i->unit }}</td>
                            <td class="px-4 py-3 text-right text-woku-muted hidden sm:table-cell">{{ $fmt($i->stock_threshold) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if ($showArchived)
                                    <form method="POST" action="{{ route('inventory.unarchive', $i) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs text-woku-muted dark:text-white/70 hover:text-woku-red">Restore</button>
                                    </form>
                                @else
                                    <button type="button" @click="openEdit({{ $i->ingredient_id }})" class="text-xs text-woku-muted dark:text-white/70 hover:text-woku-red mr-3">Edit</button>
                                    <form method="POST" action="{{ route('inventory.archive', $i) }}" class="inline"
                                          onsubmit="return confirm('Archive this ingredient?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs text-woku-muted dark:text-white/70 hover:text-woku-red">Archive</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-woku-muted">No ingredients in this view.</td>
                        </tr>
                    @endforelse

                    {{-- Shown only when the search matches nothing but the
                         table has rows. Uses the same colspan as the fallback. --}}
                    <tr x-show="query !== '' && visibleCount === 0" x-cloak>
                        <td colspan="5" class="px-4 py-8 text-center text-woku-muted">
                            No ingredients match &ldquo;<span class="font-medium text-woku-ink dark:text-white" x-text="query"></span>&rdquo;.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if ($lowOnly && $lowCans->isNotEmpty())
            <div class="{{ $card }} p-4 sm:p-5 mt-5">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Drinks Running Low</p>
                    <a href="{{ route('products.index', ['category' => 'canned_drink']) }}" class="text-xs text-woku-muted dark:text-white/70 hover:text-woku-red">Open Products</a>
                </div>
                <div class="space-y-2 text-sm">
                    @foreach ($lowCans as $drink)
                        <div class="flex justify-between gap-3">
                            <span class="font-medium">{{ $drink->ingredient_name }}</span>
                            <span class="{{ (float) $drink->current_stock <= 0 ? 'text-woku-red' : 'text-amber-600' }}">
                                {{ $fmt($drink->current_stock) }} {{ (float) $drink->current_stock === 1.0 ? 'can' : 'cans' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div x-show="open" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3 sm:p-4"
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

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="{{ $label }}">Name</label>
                        <input type="text" name="ingredient_name" x-model="form.name" required class="{{ $input }}">
                    </div>

                    <div>
                        <label class="{{ $label }}">Category</label>
                        <select name="category" x-model="form.category" class="{{ $select }}">
                            <option value="raw" class="{{ $option }}">Raw</option>
                            <option value="condiments" class="{{ $option }}">Condiments</option>
                            <option value="disposables" class="{{ $option }}">Disposables</option>
                        </select>
                    </div>

                    <div>
                        <label class="{{ $label }}">Recipe unit</label>
                        <select name="unit" x-model="form.unit" class="{{ $select }}">
                            @foreach ($units as $u)
                                <option value="{{ $u }}" class="{{ $option }}">{{ $u }}</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-woku-muted mt-1">How recipes measure this ingredient.</p>
                    </div>

                    <div>
                        <label class="{{ $label }}">Count unit</label>
                        <select name="stock_unit" x-model="form.stock_unit" class="{{ $select }}">
                            <option value="" class="{{ $option }}">Same as recipe unit</option>
                            @foreach ($units as $u)
                                <option value="{{ $u }}" class="{{ $option }}">{{ $u }}</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-woku-muted mt-1">How the cashier counts it on the shelf.</p>
                    </div>

                    <div x-show="form.stock_unit" x-cloak>
                        <label class="{{ $label }}">Factor</label>
                        <input type="number" step="0.01" min="0.01" name="stock_unit_factor"
                               x-model="form.stock_unit_factor" class="{{ $input }}">
                        <p class="text-xs text-woku-muted mt-1">
                            1 <span x-text="form.stock_unit || 'unit'"></span> =
                            <span x-text="form.stock_unit_factor"></span> <span x-text="form.unit"></span>
                        </p>
                    </div>

                    <div>
                        <label class="{{ $label }}" x-text="form.id ? 'Current stock' : 'Opening stock'"></label>
                        <input type="number" step="0.01" min="0" name="current_stock" x-model="form.current_stock" required class="{{ $input }}">
                        <p class="text-xs text-woku-muted mt-1">Entered in the recipe unit (<span x-text="form.unit"></span>).</p>
                    </div>

                    <div>
                        <label class="{{ $label }}">Low-stock threshold</label>
                        <input type="number" step="0.01" min="0" name="stock_threshold" x-model="form.stock_threshold" required class="{{ $input }}">
                        <p class="text-xs text-woku-muted mt-1">Also in the recipe unit.</p>
                    </div>

                    <div class="sm:col-span-2" x-show="quantityEdited">
                        <label class="{{ $label }}">Reason for changing stock</label>
                        <input type="text" name="adjustment_reason" x-model="form.adjustment_reason" maxlength="255"
                               :required="quantityEdited" placeholder="e.g. Physical count, spoilage, spill"
                               class="{{ $input }}">
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 mt-5">
                    <button type="button" @click="open = false"
                            class="w-full sm:w-auto px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">Cancel</button>
                    <button type="submit"
                            class="w-full sm:w-auto px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-white transition">Save</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('inventoryApp', () => ({
                ingredients: @json($ingredientsForJs),
                catalog: @json($searchCatalog),
                open: @json($reopenModal),
                form: @json($formState),
                storeUrl: @json($storeUrl),
                updateUrl: @json($updateUrl),
                query: '',

                get formAction() {
                    return this.form.id ? this.updateUrl.replace('__ID__', this.form.id) : this.storeUrl;
                },

                get quantityEdited() {
                    return !!this.form.id
                        && Number(this.form.current_stock) !== Number(this.form.original_quantity);
                },

                get visibleCount() {
                    if (this.query.trim() === '') {
                        return this.catalog.length;
                    }
                    const q = this.query.trim().toLowerCase();
                    return this.catalog.filter(i => i.name.includes(q)).length;
                },

                matches(id) {
                    if (this.query.trim() === '') return true;
                    const q = this.query.trim().toLowerCase();
                    const row = this.catalog.find(i => i.id === id);
                    return row ? row.name.includes(q) : true;
                },

                openAdd() {
                    this.form = {
                        id: null, name: '', category: 'raw', unit: 'pc',
                        stock_unit: '', stock_unit_factor: 1,
                        current_stock: 0, original_quantity: 0, stock_threshold: 0,
                        adjustment_reason: '',
                    };
                    this.open = true;
                },

                openEdit(id) {
                    const i = this.ingredients[id];
                    this.form = {
                        id: i.id, name: i.name, category: i.category, unit: i.unit,
                        stock_unit: i.stock_unit || '',
                        stock_unit_factor: i.stock_unit_factor || 1,
                        current_stock: i.current_stock, original_quantity: i.current_stock,
                        stock_threshold: i.stock_threshold, adjustment_reason: '',
                    };
                    this.open = true;
                },
            }));
        });
    </script>
</x-app-layout>