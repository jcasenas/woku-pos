<x-app-layout>
    <x-slot name="header">Audit</x-slot>

    @php
        $input = 'w-full h-10 rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black/60 '
               . 'text-woku-ink dark:text-woku-cream placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black '
                . 'text-woku-ink dark:text-woku-cream text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $option = 'dark:bg-woku-black dark:text-woku-cream';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5';
        $pillOn = 'bg-woku-red text-woku-cream';
        $pillOff = 'bg-white dark:bg-woku-black/40 text-woku-muted border border-black/5 dark:border-white/5';
        $primary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-woku-cream transition';
        $link = 'text-xs text-woku-muted hover:text-woku-red';

        $tabs = ['orders' => 'Orders', 'logins' => 'Logins', 'activity' => 'Activity'];
        $roleLabels = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'cashier' => 'Cashier'];
        $methods = ['cash' => 'Cash', 'gcash' => 'GCash'];

        // Tab links keep the date range and person, but not the type filter (it only exists on Activity)
        $keep = array_filter(['from' => $from->toDateString(), 'to' => $to->toDateString(), 'user' => $userId]);
    @endphp

    {{-- Spacing lives here (not in Tailwind classes) so it looks the same whatever the stylesheet was built with --}}
    <style>
        .audit-page > * + * { margin-top: 1.75rem; }          /* every block sits 28px below the one above */
        .audit-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 1.25rem; padding: 1.25rem 1.5rem; }
        .audit-filters > div { min-width: 11rem; }
        .audit-filters > div.audit-date { min-width: 10rem; }
        .audit-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; }
        .audit-summary > div { padding: 1rem 1.25rem; }
        .audit-title { margin: 0 0 0.875rem; }                 /* heading -> its table */
        @media (max-width: 640px) { .audit-summary { grid-template-columns: 1fr; } }
    </style>

    <div class="audit-page">

    {{-- Tabs --}}
    <div class="flex gap-2">
        @foreach ($tabs as $key => $tabLabel)
            <a href="{{ route('audit.index', ['tab' => $key] + $keep) }}"
               class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition {{ $tab === $key ? $pillOn : $pillOff }}">
                {{ $tabLabel }}
            </a>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('audit.index') }}" class="{{ $card }} audit-filters">
        <input type="hidden" name="tab" value="{{ $tab }}">

        <div class="audit-date">
            <label class="{{ $label }}">From</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="{{ $input }}">
        </div>
        <div class="audit-date">
            <label class="{{ $label }}">To</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}" class="{{ $input }}">
        </div>
        <div>
            <label class="{{ $label }}">{{ $tab === 'orders' ? 'Cashier' : 'Person' }}</label>
            <select name="user" class="{{ $select }}">
                <option value="" class="{{ $option }}">All Staff</option>
                @foreach ($staff as $person)
                    <option value="{{ $person->id }}" class="{{ $option }}" {{ $userId === $person->id ? 'selected' : '' }}>{{ $person->name }} ({{ $roleLabels[$person->role] ?? $person->role }})</option>
                @endforeach
            </select>
        </div>
        @if ($tab === 'activity')
            <div>
                <label class="{{ $label }}">Type</label>
                <select name="type" class="{{ $select }}">
                    <option value="" class="{{ $option }}">All Actions</option>
                    @foreach (\App\Models\AuditLog::TYPES as $prefix => $typeLabel)
                        <option value="{{ $prefix }}" class="{{ $option }}" {{ $type === $prefix ? 'selected' : '' }}>{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <button type="submit" class="{{ $primary }}">Apply</button>
    </form>

    @if ($tab === 'orders')
        {{-- Summary --}}
        <div class="audit-summary">
            <div class="rounded-xl bg-woku-sand dark:bg-white/5 px-4 py-3">
                <p class="text-xs text-woku-muted uppercase tracking-wide">Orders</p>
                <p class="text-lg font-semibold mt-0.5">{{ number_format($totalOrders) }}</p>
            </div>
            <div class="rounded-xl bg-woku-sand dark:bg-white/5 px-4 py-3">
                <p class="text-xs text-woku-muted uppercase tracking-wide">Net Sales</p>
                <p class="text-lg font-semibold mt-0.5">₱{{ number_format($totalSales, 2) }}</p>
            </div>
            <div class="rounded-xl bg-woku-sand dark:bg-white/5 px-4 py-3">
                <p class="text-xs text-woku-muted uppercase tracking-wide">Voided</p>
                <p class="text-lg font-semibold mt-0.5">{{ number_format($voided) }}</p>
            </div>
        </div>

        {{-- By cashier --}}
        <div>
        <p class="audit-title text-xs font-medium text-woku-muted uppercase tracking-wide">By Cashier</p>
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

        {{-- Every order --}}
        <div>
        <p class="audit-title text-xs font-medium text-woku-muted uppercase tracking-wide">All Orders</p>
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
                                @if ($order->status !== 'completed')
                                    <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-red-50 text-woku-red">Voided</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-woku-muted">{{ $order->created_at->format('M j, g:i A') }}</td>
                            <td class="px-4 py-3">{{ $order->cashier->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">{{ (int) $order->order_items_sum_quantity }}</td>
                            <td class="px-4 py-3 text-woku-muted">{{ $methods[$order->payment_method] ?? $order->payment_method }}</td>
                            <td class="px-4 py-3 text-right font-medium">₱{{ number_format($order->total, 2) }}</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('receipts.show', $order) }}" class="{{ $link }}">View Receipt</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-woku-muted">No orders in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </div>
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
                                    <span class="text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-woku-sand dark:bg-white/10 text-woku-muted">Logged out</span>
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
    @endif

    <div>{{ $rows->links() }}</div>

    @if ($tab === 'logins')
        <p class="text-xs text-woku-muted">A logout is recorded when someone signs out or is deactivated. A session that simply times out isn't recorded.</p>
    @endif
    </div>
</x-app-layout>