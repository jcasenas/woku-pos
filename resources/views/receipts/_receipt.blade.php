@php
    $fmt = function ($value, string $type = 'text') {
        if ($type === 'money') {
            $n = (float) $value;
            return ($n < 0 ? '−' : '') . '₱' . number_format(abs($n), 2);
        }
        return (string) $value;
    };
@endphp

<div class="receipt">
    <div class="center name">{{ $receipt['business']['name'] }}</div>
    @foreach ($receipt['business']['lines'] as $businessLine)
        <div class="center">{{ $businessLine }}</div>
    @endforeach

    <div class="center provisional">Provisional Receipt</div>

    <div class="rule"></div>

    @if ($receipt['order']['voided'])
        <div class="void">VOIDED</div>
    @endif
    <div class="row"><span>Order No.</span><span>#{{ $receipt['order']['number'] }}</span></div>
    <div class="row"><span>Date</span><span>{{ $receipt['order']['date'] }} {{ $receipt['order']['time'] }}</span></div>

    @foreach ($receipt['discount'] as [$label, $value, $type])
        <div class="row"><span>{{ $label }}</span><span>{{ $fmt($value, $type) }}</span></div>
    @endforeach

    <div class="rule"></div>

    @foreach ($receipt['lines'] as $line)
        <div class="row">
            <span class="grow">{{ $line['qty'] }} x {{ $line['name'] }}</span>
            <span>{{ $fmt($line['total'], 'money') }}</span>
        </div>
        @if ($line['toppings'])
            <div class="sub">+ {{ $line['toppings'] }}</div>
        @endif
        @if ($line['qty'] > 1)
            <div class="sub">{{ $fmt($line['unit_price'], 'money') }} each</div>
        @endif
    @endforeach

    <div class="rule"></div>

    @foreach ($receipt['totals'] as [$label, $value, $type])
        <div class="row {{ $label === 'TOTAL' ? 'total' : '' }}">
            <span>{{ $label }}</span>
            <span>{{ $fmt($value, $type) }}</span>
        </div>
    @endforeach

    <div class="rule"></div>

    @foreach ($receipt['payment'] as [$label, $value, $type])
        <div class="row">
            <span>{{ $label }}</span>
            <span>{{ $fmt($value, $type) }}</span>
        </div>
    @endforeach

    <div class="rule"></div>

    <div class="center cashier">Served by {{ $receipt['order']['cashier'] }}</div>

    <div class="footer-gap"></div>

    <div class="center">{{ $receipt['footer'] }}</div>

    <div class="disclaimer-gap"></div>
    
    <div class="center disclaimer">THIS DOCUMENT IS NOT VALID FOR CLAIM OF INPUT TAX</div>
</div>