<x-app-layout>
    <x-slot name="header">Dashboard</x-slot>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

        <div class="bg-white dark:bg-woku-black/40 rounded-2xl p-5 border border-black/5 dark:border-white/5">
            <p class="text-sm text-woku-muted">Today's Sales</p>
            <p class="text-2xl font-semibold mt-1">₱{{ number_format($todaysSalesTotal, 2) }}</p>
            <p class="text-xs text-woku-muted mt-1">{{ $todaysOrderCount }} order{{ $todaysOrderCount === 1 ? '' : 's' }} today</p>
        </div>

        <div class="bg-white dark:bg-woku-black/40 rounded-2xl p-5 border border-black/5 dark:border-white/5">
            <p class="text-sm text-woku-muted">Low Stock Items</p>
            <p class="text-2xl font-semibold mt-1 {{ $lowStockCount > 0 ? 'text-woku-red' : '' }}">{{ $lowStockCount }}</p>
            <p class="text-xs text-woku-muted mt-1">need restocking</p>
        </div>

        <div class="bg-white dark:bg-woku-black/40 rounded-2xl p-5 border border-black/5 dark:border-white/5">
            <p class="text-sm text-woku-muted">Active Menu Items</p>
            <p class="text-2xl font-semibold mt-1">{{ $activeMenuItemCount }}</p>
            <p class="text-xs text-woku-muted mt-1">currently sellable</p>
        </div>

        <div class="bg-white dark:bg-woku-black/40 rounded-2xl p-5 border border-black/5 dark:border-white/5">
            <p class="text-sm text-woku-muted">Top Seller Today</p>
            <p class="text-2xl font-semibold mt-1">{{ $topSeller->name ?? '—' }}</p>
            <p class="text-xs text-woku-muted mt-1">{{ $topSeller->qty_sold ?? 0 }} sold</p>
        </div>
    </div>

    <div class="bg-white dark:bg-woku-black/40 rounded-2xl p-5 border border-black/5 dark:border-white/5">
        <h2 class="font-semibold mb-3">Ingredients Needing Restock</h2>

        @if ($lowStockItems->isEmpty())
            <p class="text-sm text-woku-muted">Nothing is below its minimum stock threshold right now.</p>
        @else
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-woku-muted border-b border-black/5 dark:border-white/5">
                        <th class="py-2 font-medium">Ingredient</th>
                        <th class="py-2 font-medium">On Hand</th>
                        <th class="py-2 font-medium">Minimum</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lowStockItems as $item)
                        <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                            <td class="py-2">{{ $item->name }}</td>
                            <td class="py-2 text-woku-red font-medium">{{ $item->quantity_on_hand }} {{ $item->unit }}</td>
                            <td class="py-2">{{ $item->min_stock_threshold }} {{ $item->unit }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</x-app-layout>
