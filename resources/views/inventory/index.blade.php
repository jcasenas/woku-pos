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

        // Card outline bumped to match the Report module.
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/[0.08] dark:border-white/5';

        $modal = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/10 shadow-xl '
               . 'w-full max-w-lg p-4 sm:p-5 max-h-[90vh] overflow-y-auto';
        $pillOn = 'bg-woku-red text-white';
        $pillOff = 'bg-white dark:bg-woku-surface-dark text-woku-muted border border-black/5 dark:border-white/5';

        // Shared footprint for the two toolbar action buttons so they read
        // as a matched pair and match the primary button sizing used on
        // the Products page (h-10, px-4, rounded-lg).
        $actionBtn = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium transition';

        $tabs = ['' => 'All', 'condiments' => 'Condiments', 'raw' => 'Raw', 'beverages' => 'Beverages', 'disposables' => 'Disposables'];
        $units = ['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack', 'bundle'];

        $stockParam = $stockParam ?? null;

        $stockFilters = [
            ''         => ['label' => 'All stock levels', 'params' => ['category' => $category]],
            'low'      => ['label' => 'Low Stock',        'params' => ['category' => $category, 'stock' => 'low']],
            'out'      => ['label' => 'Out of Stock',     'params' => ['category' => $category, 'stock' => 'out']],
            'expiring' => ['label' => 'Near Expiry',      'params' => ['category' => $category, 'stock' => 'expiring']],
        ];

        $archivedParams = ['category' => $category, 'archived' => 1];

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

        $viewLabel = match (true) {
            $outOnly      => 'Showing out-of-stock ingredients only.',
            $lowOnly      => 'Showing ingredients that are low but not yet out.',
            $expiringOnly => 'Showing raw ingredients nearing expiry.',
            $showArchived => 'Showing archived ingredients.',
            default       => null,
        };

        $stockTriggerLabel = match (true) {
            $showArchived => 'Archived',
            $outOnly      => 'Out of Stock',
            $lowOnly      => 'Low Stock',
            $expiringOnly => 'Near Expiry',
            default       => 'All stock levels',
        };
        $stockFilterActive = $lowOnly || $outOnly || $expiringOnly || $showArchived;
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
            .inv-chip.is-on { color: #E1382D; border-color: rgba(225, 56, 45, 0.45); background: rgba(225, 56, 45, 0.08); }
        </style>

        <div class="inv-toolbar">
            <div class="inv-filters">
                @foreach ($tabs as $key => $tabLabel)
                    <a href="{{ route('inventory.index', array_filter(['category' => $key, 'archived' => $showArchived ? 1 : null, 'stock' => $stockParam])) }}"
                       class="px-3 sm:px-4 py-1.5 rounded-full text-xs sm:text-sm font-medium whitespace-nowrap transition {{ ($category ?? '') === $key ? $pillOn : $pillOff }}">
                        {{ $tabLabel }}
                    </a>
                @endforeach

                <span class="inv-divider" aria-hidden="true"></span>

                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open"
                            aria-haspopup="true" :aria-expanded="open"
                            class="inv-chip border transition
                                   {{ $stockFilterActive
                                        ? 'is-on'
                                        : 'border-black/25 dark:border-white/30 text-woku-muted dark:text-white/70 hover:text-woku-red' }}">
                        <span class="hidden sm:inline">Show:&nbsp;</span><span class="font-semibold">{{ $stockTriggerLabel }}</span>
                        <svg viewBox="0 0 24 24" class="w-3.5 h-3.5 transition-transform" :class="open ? 'rotate-180' : ''"
                             fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 9l6 6 6-6"/>
                        </svg>
                    </button>

                    <div x-show="open" x-cloak x-transition.origin.top.left
                         class="absolute z-30 mt-2 min-w-[13rem] rounded-xl border border-black/10 dark:border-white/10 bg-white dark:bg-woku-surface-dark shadow-lg overflow-hidden">
                        @foreach ($stockFilters as $key => $filter)
                            @php
                                $isActive = ! $showArchived
                                    && (($key === '' && ! $stockFilterActive) || ($key !== '' && $stockParam === $key));
                            @endphp
                            <a href="{{ route('inventory.index', array_filter($filter['params'])) }}"
                               @click="open = false"
                               class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm transition
                                      {{ $isActive ? 'text-woku-red font-medium' : 'text-woku-ink dark:text-white hover:bg-black/5 dark:hover:bg-white/5' }}">
                                <span>{{ $filter['label'] }}</span>
                                @if ($isActive)
                                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 12.5l4.5 4.5L19 7"/>
                                    </svg>
                                @endif
                            </a>
                        @endforeach

                        <div class="border-t border-black/5 dark:border-white/5"></div>

                        <a href="{{ route('inventory.index', array_filter($archivedParams)) }}"
                           @click="open = false"
                           class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm transition
                                  {{ $showArchived ? 'text-woku-red font-medium' : 'text-woku-ink dark:text-white hover:bg-black/5 dark:hover:bg-white/5' }}">
                            <span>Archived</span>
                            @if ($showArchived)
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 12.5l4.5 4.5L19 7"/>
                                </svg>
                            @endif
                        </a>
                    </div>
                </div>
            </div>

            <div class="inv-actions flex-wrap">
                <button type="button" @click="openAdd()"
                        class="{{ $actionBtn }} border border-black/25 dark:border-white/30 text-woku-muted dark:text-white/70 hover:text-woku-red">
                    + Add Ingredient
                </button>
                <a href="{{ route('inventory.restock') }}"
                   class="{{ $actionBtn }} bg-woku-red hover:bg-woku-red-dark text-white">
                    Restock
                </a>
            </div>
        </div>

        @if ($viewLabel)
            <p class="mb-4 text-sm text-woku-muted">{{ $viewLabel }}</p>
        @endif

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

        {{-- Table + side panels. On lg and up: 2/3 table, 1/3 panels stacked.
             Below lg: table first, panels below. --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

            {{-- Inventory table — takes 2/3 on desktop --}}
            <div class="lg:col-span-2 min-w-0">
                <div class="{{ $card }} overflow-x-auto">
                    <table class="w-full text-sm min-w-[520px]">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-woku-muted bg-woku-band dark:bg-white/[0.04] border-b border-black/[0.08] dark:border-white/5">
                                <th class="px-3 sm:px-4 py-3 font-medium">Ingredient</th>
                                <th class="px-3 sm:px-4 py-3 font-medium hidden md:table-cell">Category</th>
                                <th class="px-3 sm:px-4 py-3 font-medium text-right">On hand</th>
                                <th class="px-3 sm:px-4 py-3 font-medium text-right hidden sm:table-cell">Min</th>
                                <th class="px-3 sm:px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ingredients as $i)
                                @php
                                    $out = (float) $i->current_stock <= 0;
                                    $low = ! $out && $i->isLowStock();
                                    $daysToExpiry = $expiryWarnings[$i->ingredient_id] ?? null;

                                    // Split the name so the last word can be glued to any
                                    // trailing badges. Leading words carry their own trailing
                                    // space so no stray whitespace nodes sneak in.
                                    $nameWords = preg_split('/\s+/', trim($i->ingredient_name));
                                    $lastWord = array_pop($nameWords);
                                    $leadingWords = $nameWords ? implode(' ', $nameWords).' ' : '';

                                    // Build the badges as a plain string. Inlining Blade
                                    // @if/@endif directives inside a single <td> line lets
                                    // the parser mis-match which @endif closes which @if,
                                    // and any newline between the last word and the first
                                    // badge renders as a collapsing space on desktop.
                                    $badges = '';

                                    if ($out) {
                                        $badges .= '<span class="ml-1.5 woku-badge-danger">Out of stock</span>';
                                    } elseif ($low) {
                                        $badges .= '<span class="ml-1.5 woku-badge-warn">Low</span>';
                                    }

                                    if (! is_null($daysToExpiry)) {
                                        if ($daysToExpiry < 0) {
                                            $badges .= '<span class="ml-1.5 woku-badge-danger">Expired</span>';
                                        } elseif ($daysToExpiry === 0) {
                                            $badges .= '<span class="ml-1.5 woku-badge-warn">Expires today</span>';
                                        } else {
                                            $badges .= '<span class="ml-1.5 woku-badge-warn">'.e($daysToExpiry).'d to expiry</span>';
                                        }
                                    }
                                @endphp
                                <tr class="border-b border-black/5 dark:border-white/5 last:border-0"
                                    x-show="matches({{ $i->ingredient_id }})">
                                    <td class="px-3 sm:px-4 py-3">
                                        <span class="font-medium">{{ $leadingWords }}<span class="whitespace-nowrap">{{ $lastWord }}{!! $badges !!}</span></span>
                                    </td>
                                    <td class="px-3 sm:px-4 py-3 text-woku-muted hidden md:table-cell">{{ $tabs[$i->category] ?? $i->category }}</td>
                                    <td class="px-3 sm:px-4 py-3 text-right whitespace-nowrap">{{ $fmt($i->current_stock) }} {{ $i->unit }}</td>
                                    <td class="px-3 sm:px-4 py-3 text-right text-woku-muted hidden sm:table-cell">{{ $fmt($i->stock_threshold) }}</td>
                                    <td class="px-3 sm:px-4 py-3 text-right whitespace-nowrap">
                                        @if ($showArchived)
                                            <form method="POST" action="{{ route('inventory.unarchive', $i) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="woku-btn-ok">Restore</button>
                                            </form>
                                        @else
                                            <button type="button" @click="openEdit({{ $i->ingredient_id }})" class="woku-btn-neutral mr-1.5">Edit</button>
                                            <form method="POST" action="{{ route('inventory.archive', $i) }}" class="inline"
                                                  onsubmit="return confirm('Archive this ingredient?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="woku-btn-warn">Archive</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-woku-muted">
                                        @if ($outOnly)
                                            Nothing is out of stock right now.
                                        @elseif ($lowOnly)
                                            Nothing is running low right now.
                                        @elseif ($expiringOnly)
                                            Nothing is close to expiring right now.
                                        @elseif ($showArchived)
                                            No archived ingredients.
                                        @else
                                            No ingredients in this view.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse

                            <tr x-show="query !== '' && visibleCount === 0" x-cloak>
                                <td colspan="5" class="px-4 py-8 text-center text-woku-muted">
                                    No ingredients match &ldquo;<span class="font-medium text-woku-ink dark:text-white" x-text="query"></span>&rdquo;.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Side panels — 1/3 on desktop, below the table on mobile.
                 Independent of the table filters: always the same 10 rows. --}}
            <div class="space-y-3 min-w-0">
                @include('inventory._panel', [
                    'key' => 'restocks',
                    'title' => 'Recent Restocks',
                    'items' => $recentRestocks,
                    'kind' => 'restock',
                    'card' => $card,
                ])

                @include('inventory._panel', [
                    'key' => 'counts',
                    'title' => 'Recent Counts',
                    'items' => $recentCounts,
                    'kind' => 'count',
                    'card' => $card,
                ])
            </div>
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
                    <p class="mb-3 text-sm rounded-lg px-3 py-2 border text-woku-red bg-red-50 border-red-200 dark:text-red-300 dark:bg-red-500/10 dark:border-red-500/20">{{ $errors->first() }}</p>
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
                            <option value="beverages" class="{{ $option }}">Beverages</option>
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
                        <input type="number" step="0.000001" min="0.000001" name="stock_unit_factor"
                               x-model="form.stock_unit_factor" class="{{ $input }}">
                        <p class="text-xs text-woku-muted mt-1">
                            1 <span x-text="form.stock_unit || 'unit'"></span> =
                            <span x-text="trimFactor(form.stock_unit_factor)"></span> <span x-text="form.unit"></span>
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

                trimFactor(value) {
                    const n = Number(value);
                    if (! isFinite(n) || n === 0) return '0';
                    return String(parseFloat(n.toFixed(6)));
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