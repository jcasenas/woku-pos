{{-- One receipt. Expects $receipt (see ReceiptService::build) --}}
@php $money = fn ($n) => ($n < 0 ? '−' : '').'₱'.number_format(abs($n), 2); @endphp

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

    @if ($receipt['order']['discount_holder'])
        <div class="row"><span>Discount</span><span>{{ $receipt['order']['discount_holder'] }}</span></div>
    @endif

    <div class="rule"></div>

    @foreach ($receipt['lines'] as $line)
        <div class="row">
            <span class="grow">{{ $line['qty'] }} x {{ $line['name'] }}</span>
            <span>{{ $money($line['total']) }}</span>
        </div>
        @if ($line['toppings'])
            <div class="sub">+ {{ $line['toppings'] }}</div>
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