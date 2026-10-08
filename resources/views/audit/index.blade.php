<x-app-layout>
    <x-slot name="header">Audit</x-slot>

    @php
        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark '
                . 'text-woku-ink dark:text-white text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-surface-dark dark:text-white';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';

        // Card outline bumped to match the Report and Inventory modules.
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/[0.08] dark:border-white/5';

        $primary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-white transition';

        // Table header row band. Same treatment across every table in
        // the app: light grey fill, stronger bottom border.
        $thead = 'text-left text-xs uppercase tracking-wide text-woku-muted bg-woku-band dark:bg-white/[0.06] border-b border-black/[0.08] dark:border-white/5';

        // Category-style section band used for the "By Cashier" and
        // "All Orders" labels, matching the Products page's in-page
        // category dividers.
        $band = 'bg-woku-bg dark:bg-white/[0.04] border-y border-black/[0.06] dark:border-white/5 px-4 py-2 rounded-lg mb-3';

        $tabs = ['orders' => 'Orders', 'voids' => 'Voids', 'logins' => 'Logins', 'activity' => 'Activity'];
        $roleLabels = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'cashier' => 'Cashier'];
        $methods = ['cash' => 'Cash', 'gcash' => 'GCash'];

        // Query string to carry across tab switches. `date` is only
        // meaningful for the Orders tab; from/to for the others. We
        // keep whichever is set so the filter state survives a tab click.
        $keep = array_filter([
            'from' => $formFrom ?? null,
            'to' => $formTo ?? null,
            'date' => $formDate ?? null,
            'user' => $userId,
            'q' => $search ?? null,
        ]);
    @endphp

    <div class="space-y-5" x-data="auditOrders()">

        <div class="flex gap-6 border-b border-black/10 dark:border-white/10">
            @foreach ($tabs as $key => $tabLabel)
                <a href="{{ route('audit.index', ['tab' => $key] + $keep) }}"
                   class="pb-2 -mb-px text-sm font-medium border-b-2 {{ $tab === $key ? 'border-woku-red text-woku-red' : 'border-transparent text-woku-muted hover:text-woku-ink dark:hover:text-white' }}">
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>

        @if ($dateRangeError)
            <div class="flex items-start gap-3 text-sm text-woku-red bg-red-50 dark:bg-red-500/10 rounded-lg px-4 py-3 border border-red-200 dark:border-red-500/20">
                <svg viewBox="0 0 24 24" class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>
                </svg>
                <span>{{ $dateRangeError }}</span>
            </div>
        @endif

        @if ($tab === 'orders')

            {{-- ==========================================================
                 ORDERS — single date + live search. No apply button.
                 ========================================================== --}}
            <div class="{{ $card }} flex flex-wrap items-end gap-3 px-5 py-4">

                <div class="shrink-0">
                    <label class="{{ $label }}">Date</label>
                    <input type="date" x-model="date" @change="refetch()" class="{{ $input }}">
                </div>

                <div class="min-w-[16rem] flex-1">
                    <label class="{{ $label }}">Order No.</label>
                    <div class="relative">
                        <svg viewBox="0 0 24 24"
                             class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-woku-muted pointer-events-none"
                             fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input type="text" x-model="search" @input.debounce.400ms="refetch()"
                               placeholder="Search within this date"
                               autocomplete="off" spellcheck="false"
                               class="{{ $input }} pl-9">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Orders</p>
                        <p class="text-lg font-semibold tabular-nums text-right">{{ number_format($totalOrders) }}</p>
                    </div>
                </div>
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Net Sales</p>
                        <p class="text-lg font-semibold tabular-nums text-right">₱{{ number_format($totalSales, 2) }}</p>
                    </div>
                </div>
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Voided</p>
                        <p class="text-lg font-semibold tabular-nums text-right">{{ number_format($voided) }}</p>
                    </div>
                </div>
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Voided Amount</p>
                        <p class="text-lg font-semibold tabular-nums text-right">₱{{ number_format($voidedSales, 2) }}</p>
                    </div>
                </div>
            </div>

            <div class="{{ $card }} overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="{{ $thead }}">
                            <th class="px-4 py-3 font-medium">Order No.</th>
                            <th class="px-4 py-3 font-medium">Date &amp; Time</th>
                            <th class="px-4 py-3 font-medium text-right">Items</th>
                            <th class="px-4 py-3 font-medium">Payment</th>
                            <th class="px-4 py-3 font-medium text-right">Total</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    @include('audit._order_rows', ['rows' => $rows, 'search' => $search])
                </table>
            </div>

            <div class="mt-4" id="audit-orders-pagination">
                {{ $rows->links() }}
            </div>

        @elseif ($tab === 'voids')

            {{-- ==========================================================
                 VOIDS — from/to range, cashier filter, Apply button.
                 ========================================================== --}}
            <form method="GET" action="{{ route('audit.index') }}"
                  x-data="{ from: '{{ $formFrom }}', to: '{{ $formTo }}' }"
                  class="{{ $card }} flex flex-wrap items-end gap-3 px-5 py-4">
                <input type="hidden" name="tab" value="voids">

                <div class="min-w-[9rem] shrink-0">
                    <label class="{{ $label }}">From</label>
                    <input type="date" name="from" x-model="from" :max="to || null" class="{{ $input }}">
                </div>
                <div class="min-w-[9rem] shrink-0">
                    <label class="{{ $label }}">To</label>
                    <input type="date" name="to" x-model="to" :min="from || null" class="{{ $input }}">
                </div>
                <div class="min-w-[10rem] shrink-0">
                    <label class="{{ $label }}">Cashier</label>
                    <select name="user" class="{{ $select }}">
                        <option value="" class="{{ $option }}">All Staff</option>
                        @foreach ($staff as $person)
                            <option value="{{ $person->user_id }}" class="{{ $option }}" {{ $userId === $person->user_id ? 'selected' : '' }}>{{ $person->name }} ({{ $roleLabels[$person->role] ?? $person->role }})</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="{{ $primary }} shrink-0">Apply</button>
            </form>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Voids</p>
                        <p class="text-lg font-semibold tabular-nums text-right">{{ number_format($voids->total()) }}</p>
                    </div>
                </div>
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Voided Amount</p>
                        <p class="text-lg font-semibold tabular-nums text-right">₱{{ number_format($voids->sum('total'), 2) }}</p>
                    </div>
                </div>
                <div class="rounded-xl bg-woku-band dark:bg-woku-band-dark px-4 py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Cups Voided</p>
                        <p class="text-lg font-semibold tabular-nums text-right">
                            {{ number_format($voids->sum(fn ($o) => $o->items->sum('quantity'))) }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="{{ $card }} overflow-hidden">
                <div class="px-5 py-3 border-b border-black/10 dark:border-white/10 bg-woku-band dark:bg-woku-band-dark">
                    <p class="text-xs font-medium text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Voided Orders</p>
                </div>

                @forelse ($voids as $order)
                    @php
                        $log = $voidLogs->get($order->order_number);
                        $description = $log?->description ?? 'No audit entry found.';
                        $approvedBy  = $log?->user?->name ?? '—';
                        $approvedAt  = $log?->created_at?->format('M j, g:i A') ?? '—';
                    @endphp

                    <div class="border-b border-black/5 dark:border-white/5 last:border-0 p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
                            <div class="min-w-0">
                                <p class="font-medium">
                                    #{{ $order->order_number }}
                                    <span class="ml-1.5 woku-badge-danger">Voided</span>
                                </p>
                                <p class="text-xs text-woku-muted mt-0.5">
                                    Rung up {{ $order->created_at->format('M j, g:i A') }} by {{ $order->cashier->name ?? '—' }}
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="font-semibold tabular-nums">₱{{ number_format($order->total, 2) }}</p>
                                <p class="text-xs text-woku-muted">{{ $methods[$order->payment_method] ?? $order->payment_method }}</p>
                            </div>
                        </div>

                        <div class="rounded-lg bg-woku-bg dark:bg-white/5 px-4 py-3 mb-3">
                            <p class="text-xs text-woku-ink/70 dark:text-white/60 uppercase tracking-wide mb-1.5">Items</p>
                            <ul class="text-sm space-y-1">
                                @foreach ($order->items as $item)
                                    <li class="flex justify-between gap-3">
                                        <span>
                                            {{ $item->quantity }} &times; {{ $item->menuItem?->menu_name ?? '—' }}
                                            @if ($item->toppings->isNotEmpty())
                                                <span class="text-xs text-woku-muted">
                                                    — @foreach ($item->toppings as $t){{ $t->topping_name }}@if (!$loop->last), @endif @endforeach
                                                </span>
                                            @endif
                                        </span>
                                        <span class="tabular-nums text-woku-muted">₱{{ number_format($item->line_total, 2) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="text-xs text-woku-muted">
                            <p class="mb-1">{{ $description }}</p>
                            <p>
                                Approved by <span class="text-woku-ink dark:text-white font-medium">{{ $approvedBy }}</span>
                                @if ($approvedAt !== '—')
                                    · {{ $approvedAt }}
                                @endif
                            </p>
                        </div>

                        <div class="mt-3 text-right">
                            <a href="{{ route('receipts.show', $order) }}" class="woku-btn-neutral">View Voided Receipt &rarr;</a>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-12 text-center text-woku-muted">
                        No voided orders in this period.
                    </div>
                @endforelse
            </div>

            <div>{{ $voids->links() }}</div>

        @else

            {{-- ==========================================================
                 LOGINS / ACTIVITY — from/to range, cashier/person filter,
                 type filter on Activity, Apply button.
                 ========================================================== --}}
            <form method="GET" action="{{ route('audit.index') }}"
                  x-data="{ from: '{{ $formFrom }}', to: '{{ $formTo }}' }"
                  class="{{ $card }} flex flex-wrap items-end gap-3 px-5 py-4">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="min-w-[9rem] shrink-0">
                    <label class="{{ $label }}">From</label>
                    <input type="date" name="from" x-model="from" :max="to || null" class="{{ $input }}">
                </div>
                <div class="min-w-[9rem] shrink-0">
                    <label class="{{ $label }}">To</label>
                    <input type="date" name="to" x-model="to" :min="from || null" class="{{ $input }}">
                </div>
                <div class="min-w-[10rem] shrink-0">
                    <label class="{{ $label }}">{{ $tab === 'activity' ? 'Person' : 'Cashier' }}</label>
                    <select name="user" class="{{ $select }}">
                        <option value="" class="{{ $option }}">All Staff</option>
                        @foreach ($staff as $person)
                            <option value="{{ $person->user_id }}" class="{{ $option }}" {{ $userId === $person->user_id ? 'selected' : '' }}>{{ $person->name }} ({{ $roleLabels[$person->role] ?? $person->role }})</option>
                        @endforeach
                    </select>
                </div>
                @if ($tab === 'activity')
                    <div class="min-w-[10rem] shrink-0">
                        <label class="{{ $label }}">Type</label>
                        <select name="type" class="{{ $select }}">
                            <option value="" class="{{ $option }}">All Actions</option>
                            @foreach (\App\Models\AuditLog::TYPES as $prefix => $typeLabel)
                                <option value="{{ $prefix }}" class="{{ $option }}" {{ $type === $prefix ? 'selected' : '' }}>{{ $typeLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="submit" class="{{ $primary }} shrink-0">Apply</button>
            </form>

            <div class="{{ $card }} overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="{{ $thead }}">
                            <th class="px-4 py-3 font-medium">When</th>
                            <th class="px-4 py-3 font-medium">Person</th>
                            <th class="px-4 py-3 font-medium">{{ $tab === 'logins' ? 'Event' : 'Action' }}</th>
                            @if ($tab === 'activity')
                                <th class="px-4 py-3 font-medium">Details</th>
                            @endif
                            <th class="px-4 py-3 font-medium">Device</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $entry)
                            <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                                <td class="px-4 py-3 text-woku-muted whitespace-nowrap">{{ $entry->created_at->format('M j, g:i:s A') }}</td>
                                <td class="px-4 py-3">
                                    <span class="font-medium">{{ $entry->user->name ?? 'Unknown' }}</span>
                                    <span class="text-xs text-woku-muted">{{ $roleLabels[$entry->user->role ?? ''] ?? '' }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($entry->action === 'auth.login')
                                        <span class="woku-badge-ok">Logged in</span>
                                    @elseif ($entry->action === 'auth.logout')
                                        <span class="woku-badge-neutral">Logged out</span>
                                    @else
                                        {{ $entry->label() }}
                                    @endif
                                </td>
                                @if ($tab === 'activity')
                                    <td class="px-4 py-3 text-woku-muted">{{ $entry->description }}</td>
                                @endif
                                <td class="px-4 py-3 text-xs text-woku-muted">{{ $entry->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $tab === 'activity' ? 5 : 4 }}" class="px-4 py-8 text-center text-woku-muted">Nothing recorded in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $rows->links() }}</div>

            @if ($tab === 'logins')
                <p class="text-xs text-woku-muted">A logout is recorded when someone signs out or is deactivated. A session that simply times out isn't recorded.</p>
            @endif
        @endif
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('auditOrders', () => ({
                date: @json($formDate),
                search: @json($search),
                inflight: null,

                async refetch() {
                    // Cancel any in-flight request so a slow older response
                    // doesn't clobber a newer one.
                    if (this.inflight) this.inflight.abort();
                    this.inflight = new AbortController();

                    const params = new URLSearchParams();
                    if (this.date) params.set('date', this.date);
                    if (this.search) params.set('q', this.search);

                    try {
                        const res = await fetch(@json(route('audit.orders.search')) + '?' + params.toString(), {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            signal: this.inflight.signal,
                        });
                        if (! res.ok) return;
                        const data = await res.json();

                        // Swap the tbody and pagination wholesale.
                        const tbody = document.getElementById('audit-orders-rows');
                        const pager = document.getElementById('audit-orders-pagination');
                        if (tbody) tbody.outerHTML = data.rows;
                        if (pager) pager.innerHTML = data.pagination;

                        // Keep the URL shareable/bookmarkable.
                        const url = new URL(window.location);
                        if (this.search) url.searchParams.set('q', this.search);
                        else url.searchParams.delete('q');
                        if (this.date) url.searchParams.set('date', this.date);
                        window.history.replaceState({}, '', url);
                    } catch (e) {
                        if (e.name !== 'AbortError') console.error(e);
                    }
                },
            }));
        });
    </script>

    @include('partials.void-modal')
</x-app-layout>