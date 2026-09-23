<x-app-layout>
    <x-slot name="header">Print Receipts</x-slot>

    @include('receipts._styles', ['width' => $width])

    <div class="no-print flex flex-wrap items-center gap-3 mb-5">
        <button type="button" onclick="window.print()"
                class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-woku-cream transition">Print Receipts</button>
        <a href="{{ route('receipts.index', array_filter(['date' => $date, 'q' => $search])) }}"
           class="px-4 py-2 rounded-lg text-sm font-medium border border-black/25 dark:border-white/30 text-woku-muted dark:text-woku-cream/70 hover:text-woku-red">Back to Receipts</a>
        <span class="text-sm text-woku-muted">
            {{ $receipts->count() }} {{ $receipts->count() === 1 ? 'receipt' : 'receipts' }} ready, one per page.
            @if ($receipts->count() >= $limit)
                Showing the first {{ $limit }}; narrow the date to print the rest.
            @endif
        </span>
    </div>

    @forelse ($receipts as $receipt)
        <div class="receipt-sheet">
            @include('receipts._receipt')
        </div>
    @empty
        <p class="text-sm text-woku-muted">There are no receipts to print for this search.</p>
    @endforelse

    <script>window.addEventListener('load', () => { if (document.querySelector('.receipt')) window.print(); });</script>
</x-app-layout>
