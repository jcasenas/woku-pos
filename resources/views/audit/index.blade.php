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
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';
        $primary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-white transition';
        $link = 'text-xs text-woku-muted dark:text-white/70 hover:text-woku-red';

        $tabs = ['orders' => 'Orders', 'voids' => 'Voids', 'logins' => 'Logins', 'activity' => 'Activity'];
        $roleLabels = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'cashier' => 'Cashier'];
        $methods = ['cash' => 'Cash', 'gcash' => 'GCash'];

        $keep = array_filter(['from' => $formFrom, 'to' => $formTo, 'user' => $userId]);
    @endphp

    <div class="space-y-5">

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

        @if ($tab === 'orders')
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

            <div>
                <p class="mb-3 text-xs font-medium text-woku-muted uppercase tracking-wide">By Cashier</p>
                <div class="{{ $card }} overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                                <th class="px-4 py-3 font-medium">Cashier</th>
                                <th class="px-4 py-3 font-medium text-right">Orders</th>
                                <th class="px-4 py-3 font-medium text-right">Cups</th>
                                <th class="px-4 py-3 font-medium text-right">Net Sales</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($perCashier as $row)
                                <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                                    <td class="px-4 py-3 font-medium">{{ $row['name'] }}</td>
                                    <td class="px-4 py-3 text-right">{{ number_format($row['orders']) }}</td>
                                    <td class="px-4 py-3 text-right">{{ number_format($row['cups']) }}</td>
                                    <td class="px-4 py-3 text-right">₱{{ number_format($row['sales'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-woku-muted">No orders in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <p class="mb-3 text-xs font-medium text-woku-muted uppercase tracking-wide">All Orders</p>
                <div class="{{ $card }} overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                                <th class="px-4 py-3 font-medium">Order No.</th>
                                <th class="px-4 py-3 font-medium">Date &amp; Time</th>
                                <th class="px-4 py-3 font-medium">Cashier</th>
                                <th class="px-4 py-3 font-medium text-right">Cups</th>
                                <th class="px-4 py-3 font-medium">Payment</th>
                                <th class="px-4 py-3 font-medium text-right">Total</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $order)
                                <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                                    <td class="px-4 py-3 font-medium">
                                        #{{ $order->order_number }}
                                        @if ($order->order_status !== 'completed')
                                            <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-red-50 text-woku-red">Voided</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-woku-muted">{{ $order->created_at->format('M j, g:i A') }}</td>
                                    <td class="px-4 py-3">{{ $order->cashier->name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-right">{{ (int) $order->items_sum_quantity }}</td>
                                    <td class="px-4 py-3 text-woku-muted">{{ $methods[$order->payment_method] ?? $order->payment_method }}</td>
                                    <td class="px-4 py-3 text-right font-medium">₱{{ number_format($order->total, 2) }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('receipts.show', $order) }}" class="{{ $link }} mr-3">View Receipt</a>
                                        @if ($order->order_status === 'completed')
                                            <button type="button"
                                                    @click="$dispatch('open-void', {
                                                        id: {{ $order->order_id }},
                                                        number: '{{ $order->order_number }}',
                                                        total: '₱{{ number_format((float) $order->total, 2) }}',
                                                    })"
                                                    class="{{ $link }}">
                                                Void
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-8 text-center text-woku-muted">No orders in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        @elseif ($tab === 'voids')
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
                    <p class="text-xs font-medium text-woku-ink/70 dark:text-white/60 uppercase tracking-wide">Voided Orders — every item, reason, and approver</p>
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
                                    <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-red-50 text-woku-red">Voided</span>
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
                            <a href="{{ route('receipts.show', $order) }}" class="{{ $link }}">View Voided Receipt &rarr;</a>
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
            <div class="{{ $card }} overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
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
                                        <span class="text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700">Logged in</span>
                                    @elseif ($entry->action === 'auth.logout')
                                        <span class="text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-woku-bg dark:bg-white/10 text-woku-muted">Logged out</span>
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
        @endif

        @if ($tab === 'logins')
            <p class="text-xs text-woku-muted">A logout is recorded when someone signs out or is deactivated. A session that simply times out isn't recorded.</p>
        @endif
    </div>

    @include('partials.void-modal')
</x-app-layout>