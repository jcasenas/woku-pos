<x-app-layout>
    <x-slot name="header">Receipt</x-slot>

    @include('receipts._styles', ['width' => $receipt['width']])

    <div class="no-print flex flex-wrap items-center gap-3 mb-5">
        @if (auth()->user()->isAdmin())
            <a href="{{ route('audit.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium border border-black/25 dark:border-white/30 text-woku-muted dark:text-woku-cream/70 hover:text-woku-red transition">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                Back to Audit
            </a>
        @else
            <a href="{{ route('receipts.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium border border-black/25 dark:border-white/30 text-woku-muted dark:text-woku-cream/70 hover:text-woku-red transition">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                Back to Receipts
            </a>
        @endif

        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-woku-cream transition">
            <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                <path d="M6 14h12v8H6z"/>
            </svg>
            Print Receipt
        </button>
    </div>

    <div class="receipt-sheet">
        @include('receipts._receipt')
    </div>

    {{-- Auto-print only when the page is opened as a normal tab (not embedded in
         the POS's hidden iframe). The iframe path is triggered by the parent
         calling contentWindow.print() after load — see pos/index.blade.php. --}}
    @if ($autoPrint && ! request()->boolean('embedded'))
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</x-app-layout>