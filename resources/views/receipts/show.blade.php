<x-app-layout>
    <x-slot name="header">Receipt</x-slot>

    @include('receipts._styles', ['width' => $receipt['width']])

    <div class="no-print flex flex-wrap items-center gap-3 mb-5">
        <button type="button" onclick="window.print()"
                class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-woku-cream transition">Print Receipt</button>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('audit.index') }}"
               class="px-4 py-2 rounded-lg text-sm font-medium border border-black/10 dark:border-white/10 text-woku-muted hover:text-woku-red">Back to Audit</a>
        @else
            <a href="{{ route('receipts.index') }}"
               class="px-4 py-2 rounded-lg text-sm font-medium border border-black/10 dark:border-white/10 text-woku-muted hover:text-woku-red">All Receipts</a>
            <a href="{{ route('pos.index') }}"
               class="px-4 py-2 rounded-lg text-sm font-medium border border-black/10 dark:border-white/10 text-woku-muted hover:text-woku-red">New Order</a>
        @endif
    </div>

    <div class="receipt-sheet">
        @include('receipts._receipt')
    </div>

    @if ($autoPrint)
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</x-app-layout>
