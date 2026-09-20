<x-app-layout>
    <x-slot name="header">Receipt</x-slot>

    <style>
        /* The receipt is always "paper": white with dark text, in light and dark mode */
        .receipt { width: {{ $receipt['width'] }}mm; max-width: 100%; margin: 0 auto; padding: 4mm 3mm; background: #fff; color: #111;
                   font-family: ui-monospace, 'Courier New', monospace; font-size: {{ $receipt['width'] === 80 ? 12 : 11 }}px; line-height: 1.35;
                   box-shadow: 0 1px 6px rgba(0, 0, 0, .15); }
        .receipt .center { text-align: center; }
        .receipt .name { font-size: 1.35em; font-weight: bold; }
        .receipt .row { display: flex; justify-content: space-between; gap: 8px; }
        .receipt .row .grow { flex: 1; min-width: 0; word-break: break-word; }
        .receipt .sub { padding-left: 1.2em; color: #444; }
        .receipt .total { font-weight: bold; font-size: 1.15em; }
        .receipt .rule { border-top: 1px dashed #111; margin: 5px 0; }
        .receipt .void { text-align: center; font-weight: bold; border: 1px solid #111; margin: 4px 0; padding: 2px 0; }

        @media print {
            @page { size: {{ $receipt['width'] }}mm auto; margin: 0; }
            aside, header, .no-print { display: none !important; }
            html, body, .h-screen { height: auto !important; overflow: visible !important; background: #fff !important; }
            main { padding: 0 !important; overflow: visible !important; }
            .receipt { box-shadow: none; margin: 0; width: {{ $receipt['width'] }}mm; }
        }
    </style>

    @php $money = fn ($n) => ($n < 0 ? '−' : '').'₱'.number_format(abs($n), 2); @endphp

    <div class="no-print flex flex-wrap items-center gap-3 mb-5">
        <button type="button" onclick="window.print()"
                class="px-4 py-2 rounded-lg text-sm font-medium bg-woku-red hover:bg-woku-red-dark text-woku-cream transition">Print Receipt</button>
        <a href="{{ route('receipts.index') }}"
           class="px-4 py-2 rounded-lg text-sm font-medium border border-black/10 dark:border-white/10 text-woku-muted hover:text-woku-red">All Receipts</a>
        <a href="{{ route('pos.index') }}"
           class="px-4 py-2 rounded-lg text-sm font-medium border border-black/10 dark:border-white/10 text-woku-muted hover:text-woku-red">New Order</a>
    </div>

    <div class="receipt">
        <div class="center name">{{ $receipt['business']['name'] }}</div>
        @foreach ($receipt['business']['lines'] as $businessLine)
            <div class="center">{{ $businessLine }}</div>
        @endforeach

        <div class="rule"></div>

        @if ($receipt['order']['voided'])
            <div class="void">VOIDED</div>
        @endif
        <div class="row"><span>Order No.</span><span>#{{ $receipt['order']['number'] }}</span></div>
        <div class="row"><span>Date</span><span>{{ $receipt['order']['date'] }} {{ $receipt['order']['time'] }}</span></div>
        <div class="row"><span>Cashier</span><span>{{ $receipt['order']['cashier'] }}</span></div>

        <div class="rule"></div>

        @foreach ($receipt['lines'] as $line)
            <div class="row">
                <span class="grow">{{ $line['qty'] }} x {{ $line['name'] }}</span>
                <span>{{ $money($line['total']) }}</span>
            </div>
            @if ($line['topping'])
                <div class="sub">+ {{ $line['topping'] }}</div>
            @endif
            @if ($line['qty'] > 1)
                <div class="sub">{{ $money($line['unit_price']) }} each</div>
            @endif
        @endforeach

        <div class="rule"></div>

        @foreach ($receipt['totals'] as [$totalLabel, $amount])
            <div class="row {{ $totalLabel === 'TOTAL' ? 'total' : '' }}"><span>{{ $totalLabel }}</span><span>{{ $money($amount) }}</span></div>
        @endforeach

        <div class="rule"></div>

        @foreach ($receipt['payment'] as [$paymentLabel, $amount])
            <div class="row"><span>{{ $paymentLabel }}</span><span>{{ $money($amount) }}</span></div>
        @endforeach

        <div class="rule"></div>

        <div class="center">{{ $receipt['footer'] }}</div>
    </div>

    @if ($autoPrint)
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</x-app-layout>
