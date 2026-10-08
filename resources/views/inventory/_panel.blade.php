{{--
    Collapsible panel for the Inventory sidebar.
    Used twice: Recent Restocks and Recent Counts.

    Expects:
      $key    — short identifier used as the localStorage key suffix
      $title  — panel heading
      $items  — Collection of InventoryTransaction rows (10 max)
      $kind   — 'restock' or 'count'
      $card   — shared card class string (passed in from the parent view)

    Collapse state persists per-panel via localStorage, matching the
    dark-mode toggle pattern in layouts/app.blade.php.
--}}
@php
    $localKey = 'woku-inv-panel-'.$key;
@endphp

<div x-data="{
        open: localStorage.getItem('{{ $localKey }}') !== 'closed',
        toggle() {
            this.open = ! this.open;
            localStorage.setItem('{{ $localKey }}', this.open ? 'open' : 'closed');
        },
     }"
     class="{{ $card }} overflow-hidden">

    <button type="button" @click="toggle()"
            :aria-expanded="open"
            class="w-full flex items-center justify-between gap-3 px-4 py-3
                   hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition">
        <span class="text-xs font-medium text-woku-muted uppercase tracking-wide text-left min-w-0 truncate">
            {{ $title }}
            <span class="ml-1 normal-case font-normal">({{ $items->count() }})</span>
        </span>
        <svg viewBox="0 0 24 24"
             class="w-4 h-4 shrink-0 text-woku-muted transition-transform duration-200"
             :class="open ? 'rotate-180' : ''"
             fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="M6 9l6 6 6-6"/>
        </svg>
    </button>

    <div x-show="open" x-collapse class="border-t border-black/5 dark:border-white/5">
        <div class="divide-y divide-black/5 dark:divide-white/5">
            @forelse ($items as $t)
                @php
                    $ingredient = $t->ingredient;
                    $unit = $t->unit;
                    $name = $ingredient?->ingredient_name ?? '—';
                    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
                @endphp

                <div class="px-4 py-2.5 text-sm">
                    {{-- Line 1: ingredient name (left) · relative time (right) --}}
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="font-medium truncate min-w-0">{{ $name }}</span>
                        <span class="text-xs text-woku-muted whitespace-nowrap shrink-0">
                            {{ $t->relativeTime() }}
                        </span>
                    </div>

                    {{-- Line 2: movement (left) · user (right) --}}
                    <div class="flex items-baseline justify-between gap-2 mt-0.5">
                        <span class="text-woku-muted tabular-nums truncate min-w-0">
                            @if ($kind === 'restock')
                                +{{ $fmt($t->quantity) }} {{ $unit }}
                            @else
                                @php
                                    $system = (float) ($t->stockCount?->system_est_quantity ?? 0);
                                    $counted = (float) ($t->stockCount?->counted_quantity ?? $t->quantity);
                                @endphp
                                {{ $fmt($system) }} &rarr; {{ $fmt($counted) }} {{ $unit }}
                            @endif
                        </span>
                        <span class="text-xs text-woku-muted truncate min-w-0 text-right">
                            {{ $t->user?->name ?? '—' }}
                        </span>
                    </div>
                </div>
            @empty
                <p class="px-4 py-6 text-center text-woku-muted text-sm">Nothing yet.</p>
            @endforelse
        </div>
    </div>
</div>