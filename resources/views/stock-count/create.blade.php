<x-app-layout>
    <x-slot name="header">Stock Count</x-slot>

    @php
        $input = 'w-full h-9 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-woku-cream placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $card = 'bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5';

        $categoryLabels = [
            'raw' => 'Raw',
            'condiments' => 'Condiments',
            'disposables' => 'Disposables',
        ];

        $totalCount = $ingredients->count();

        $ingredientSearch = $ingredients->map(fn ($i) => [
            'id' => $i->ingredient_id,
            'name' => strtolower($i->ingredient_name),
            'category' => $i->category,
        ])->values();
    @endphp

    {{-- -mx-6 -mt-6 pulls this page's content out of <main>'s p-6 padding.
         The sticky filter bar inside then pins flush to the topbar with top-0.
         Content below gets its padding back via the inner px-6 py-6 wrapper. --}}
    <div x-data="stockCountApp()" class="-mx-6 -mt-6">

        {{-- Sticky filter bar.
             top-0 pins flush to the topbar because the parent's -mt-6 moved
             this whole wrapper up into <main>'s top padding.
             pt-6 restores the visual spacing at the top. --}}
        <div class="sticky top-0 z-30 px-6 pt-6 pb-4
                    bg-[#FAF9F6] dark:bg-[#121211]
                    border-b-2 border-black/10 dark:border-white/15
                    shadow-[0_4px_12px_rgba(0,0,0,0.06)] dark:shadow-[0_4px_12px_rgba(0,0,0,0.4)]">
            <div class="flex items-center justify-between gap-3 mb-2">
                <p class="text-sm font-medium">Filter Ingredients</p>
                <div class="text-sm text-woku-muted whitespace-nowrap">
                    <span class="font-semibold text-woku-ink dark:text-woku-cream" x-text="countedCount"></span>
                    of {{ $totalCount }} counted
                </div>
            </div>

            <div class="relative">
                <svg viewBox="0 0 24 24" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-woku-muted pointer-events-none"
                     fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>
                </svg>
                <input type="text" x-model="query" placeholder="Filter ingredients&hellip;"
                       autocomplete="off" autocorrect="off" spellcheck="false"
                       class="{{ $input }} pl-9">
            </div>

            <div class="h-1 rounded-full bg-black/5 dark:bg-white/10 overflow-hidden mt-3">
                <div class="h-full bg-woku-red transition-all"
                     :style="'width: ' + (countedCount / {{ $totalCount }} * 100) + '%'"></div>
            </div>
        </div>

        {{-- Rest of the page — padding restored here so the ingredient cards
             line up with the rest of the app. --}}
        <div class="px-6 py-6">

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

            <form method="POST" action="{{ route('stock-count.store') }}" @submit="confirmSubmit($event)">
                @csrf

                @foreach ($categoryLabels as $categoryKey => $categoryLabel)
                    @php
                        $group = $grouped[$categoryKey] ?? collect();
                        $sectionTotal = $group->count();
                    @endphp
                    @continue($group->isEmpty())

                    <div class="{{ $card }} mb-3 overflow-hidden relative z-0"
                         x-show="sectionHasMatches('{{ $categoryKey }}')"
                         x-data="{ open: false }"
                         :class="open ? 'ring-1 ring-black/5 dark:ring-white/5' : ''">

                        <button type="button" @click="open = !open"
                                class="w-full px-4 py-3 flex items-center justify-between gap-3 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <svg viewBox="0 0 24 24"
                                     class="w-4 h-4 shrink-0 text-woku-muted transition-transform"
                                     :class="open ? 'rotate-90' : ''"
                                     fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 6l6 6-6 6"/>
                                </svg>
                                <span class="text-sm font-medium">{{ $categoryLabel }}</span>
                                <span class="text-xs text-woku-muted truncate"
                                      x-text="sectionCount('{{ $categoryKey }}') + ' of {{ $sectionTotal }}'"></span>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <div class="w-24 h-1 rounded-full bg-black/5 dark:bg-white/10 overflow-hidden hidden sm:block">
                                    <div class="h-full transition-all"
                                         :class="sectionCount('{{ $categoryKey }}') === {{ $sectionTotal }} ? 'bg-emerald-500' : 'bg-woku-red'"
                                         :style="'width: ' + (sectionCount('{{ $categoryKey }}') / {{ $sectionTotal }} * 100) + '%'"></div>
                                </div>
                                <span class="text-xs font-medium tabular-nums w-8 text-right"
                                      :class="sectionCount('{{ $categoryKey }}') === {{ $sectionTotal }} ? 'text-emerald-600' : 'text-woku-muted'"
                                      x-text="sectionCount('{{ $categoryKey }}') + '/{{ $sectionTotal }}'"></span>
                            </div>
                        </button>

                        <div x-show="open || query !== ''" x-collapse class="border-t border-black/5 dark:border-white/5">
                            <div class="divide-y divide-black/5 dark:divide-white/5">
                                @foreach ($group as $ingredient)
                                    <div class="px-4 py-2 grid grid-cols-12 gap-2 items-center"
                                         x-show="matchesFilter('{{ strtolower($ingredient->ingredient_name) }}')"
                                         data-category="{{ $categoryKey }}"
                                         data-id="{{ $ingredient->ingredient_id }}">

                                        <div class="col-span-7 min-w-0">
                                            <p class="text-sm font-medium leading-tight truncate">{{ $ingredient->ingredient_name }}</p>
                                            <p class="text-xs text-woku-muted leading-tight">in {{ $ingredient->unit }}</p>
                                        </div>

                                        <div class="col-span-4">
                                            <label class="sr-only" for="count-{{ $ingredient->ingredient_id }}">Counted quantity</label>
                                            <input
                                                id="count-{{ $ingredient->ingredient_id }}"
                                                type="text"
                                                inputmode="decimal"
                                                placeholder="—"
                                                name="counts[{{ $ingredient->ingredient_id }}]"
                                                x-model="counts[{{ $ingredient->ingredient_id }}]"
                                                @keydown="blockNonNumeric($event)"
                                                @paste="sanitizePaste($event)"
                                                @input="sanitizeInput($event, {{ $ingredient->ingredient_id }})"
                                                class="{{ $input }} tabular-nums text-right pr-2"
                                            >
                                        </div>

                                        <div class="col-span-1 flex items-center justify-end gap-1">
                                            <button type="button"
                                                    @click="toggleRemark({{ $ingredient->ingredient_id }})"
                                                    class="w-6 h-6 flex items-center justify-center rounded text-woku-muted dark:text-woku-cream/70 hover:text-woku-red"
                                                    :class="remarksOpen[{{ $ingredient->ingredient_id }}] || remarks[{{ $ingredient->ingredient_id }}] ? 'text-woku-red' : ''"
                                                    title="Add note">
                                                <svg viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                                </svg>
                                            </button>
                                            <button type="button"
                                                    @click="counts[{{ $ingredient->ingredient_id }}] = ''"
                                                    x-show="counts[{{ $ingredient->ingredient_id }}] !== '' && counts[{{ $ingredient->ingredient_id }}] !== null"
                                                    class="w-6 h-6 flex items-center justify-center rounded text-woku-muted dark:text-woku-cream/70 hover:text-woku-red"
                                                    title="Clear count">
                                                <svg viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                                    <path d="M6 6l12 12M18 6L6 18"/>
                                                </svg>
                                            </button>
                                        </div>

                                        <div class="col-span-12 -mt-1"
                                             x-show="remarksOpen[{{ $ingredient->ingredient_id }}] || remarks[{{ $ingredient->ingredient_id }}]"
                                             x-transition>
                                            <input
                                                type="text"
                                                maxlength="255"
                                                placeholder="Note (optional)"
                                                name="remarks[{{ $ingredient->ingredient_id }}]"
                                                x-model="remarks[{{ $ingredient->ingredient_id }}]"
                                                class="{{ $input }} text-xs"
                                            >
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach

                <div x-show="visibleCount === 0" class="{{ $card }} p-8 text-center text-woku-muted">
                    No ingredients match "<span x-text="query" class="font-medium text-woku-ink dark:text-woku-cream"></span>".
                </div>

                <div class="sticky bottom-0 z-20 -mx-6 px-6 py-4 mt-4
                            bg-[#FAF9F6] dark:bg-[#121211]
                            border-t-2 border-black/25 dark:border-white/30
                            shadow-[0_-4px_12px_rgba(0,0,0,0.06)] dark:shadow-[0_-4px_12px_rgba(0,0,0,0.4)]">
                    <div class="flex items-center justify-between gap-4">
                        <p class="text-sm text-woku-muted">
                            <span class="font-semibold text-woku-ink dark:text-woku-cream" x-text="countedCount"></span>
                            of {{ $totalCount }} counted
                            <span x-show="countedCount < {{ $totalCount }}" class="text-woku-muted">
                                &middot; <span x-text="{{ $totalCount }} - countedCount"></span> skipped
                            </span>
                        </p>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('stock-count.create') }}"
                               class="px-4 py-2 rounded-lg text-sm text-woku-muted border border-black/25 dark:border-white/30">
                                Reset
                            </a>
                            <button type="submit"
                                    :disabled="countedCount === 0"
                                    class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-woku-cream transition disabled:opacity-40 disabled:cursor-not-allowed">
                                Submit Count
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('stockCountApp', () => ({
                counts: {},
                remarks: {},
                remarksOpen: {},
                query: '',

                catalog: @json($ingredientSearch),

                get countedCount() {
                    return Object.values(this.counts).filter(v => v !== '' && v !== null && v !== undefined).length;
                },

                get visibleCount() {
                    return this.query === ''
                        ? this.catalog.length
                        : this.catalog.filter(i => i.name.includes(this.query.toLowerCase())).length;
                },

                matchesFilter(name) {
                    if (this.query === '') return true;
                    return name.includes(this.query.toLowerCase());
                },

                sectionHasMatches(category) {
                    if (this.query === '') return true;
                    return this.catalog.some(i =>
                        i.category === category && i.name.includes(this.query.toLowerCase())
                    );
                },

                sectionCount(category) {
                    const ids = this.catalog
                        .filter(i => i.category === category)
                        .map(i => i.id);
                    return ids.filter(id => this.counts[id] !== '' && this.counts[id] !== null && this.counts[id] !== undefined).length;
                },

                toggleRemark(id) {
                    this.remarksOpen[id] = !this.remarksOpen[id];
                },

                blockNonNumeric(event) {
                    const allowed = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End'];
                    if (allowed.includes(event.key)) return;
                    if ((event.ctrlKey || event.metaKey) && ['a', 'c', 'v', 'x'].includes(event.key.toLowerCase())) return;

                    if (event.key === '.') {
                        if (event.target.value.includes('.')) {
                            event.preventDefault();
                        }
                        return;
                    }

                    if (!/^[0-9]$/.test(event.key)) {
                        event.preventDefault();
                    }
                },

                sanitizePaste(event) {
                    event.preventDefault();
                    const text = (event.clipboardData || window.clipboardData).getData('text');
                    let clean = text.replace(/[^0-9.]/g, '');
                    const parts = clean.split('.');
                    if (parts.length > 2) {
                        clean = parts[0] + '.' + parts.slice(1).join('');
                    }
                    document.execCommand('insertText', false, clean);
                },

                sanitizeInput(event, id) {
                    const v = String(this.counts[id] ?? '');
                    let clean = v.replace(/[^0-9.]/g, '');
                    const parts = clean.split('.');
                    if (parts.length > 2) {
                        clean = parts[0] + '.' + parts.slice(1).join('');
                    }
                    if (clean !== v) {
                        this.counts[id] = clean;
                    }
                },

                confirmSubmit(event) {
                    const counted = this.countedCount;
                    const total = this.catalog.length;

                    if (counted === 0) {
                        event.preventDefault();
                        return;
                    }

                    const message = counted < total
                        ? `Submit ${counted} of ${total} counts? ${total - counted} ingredients will be skipped.`
                        : `Submit all ${counted} counts?`;

                    if (!confirm(message)) {
                        event.preventDefault();
                    }
                },
            }));
        });
    </script>
</x-app-layout>