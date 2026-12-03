@php
    $o = $orderData;
    $groups = $o->order_details->groupBy(function ($d) { return $d->member_name ?: ''; });
    $created = \Carbon\Carbon::parse($o->created_at)->timezone('Europe/London');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Kitchen ticket #{{ $o->id }}</title>
    <style>
        @page { size: 80mm auto; margin: 4mm; }
        * { box-sizing: border-box; }
        body { width: 72mm; margin: 0 auto; font-family: "Courier New", monospace; font-size: 13px; color: #000; }
        h1 { font-size: 22px; margin: 0; text-align: center; }
        .c { text-align: center; }
        .big { font-size: 18px; font-weight: bold; }
        .line { border-top: 1px dashed #000; margin: 8px 0; }
        .member { font-weight: bold; font-size: 14px; margin: 8px 0 4px; text-transform: uppercase; }
        .item { margin: 0 0 6px; }
        .item b { font-size: 15px; }
        .opt { padding-left: 14px; }
        .no { padding-left: 14px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; }
        td.r { text-align: right; }
        .tools { text-align: center; margin: 14px 0; }
        .tools button { font-size: 14px; padding: 8px 14px; cursor: pointer; }
        @media print { .tools { display: none; } }
    </style>
</head>
<body>
    <div class="tools">
        <button onclick="window.print()">Print</button>
        <button onclick="window.close()">Close</button>
    </div>

    <h1>GRILL &amp; THRILL</h1>
    <div class="c">Gants Hill · 020 8551 4329</div>
    <div class="line"></div>

    <div class="c big">ORDER #{{ $o->id }}</div>
    <div class="c big">{{ strtoupper($o->delivery_method ?: 'PICKUP') }}</div>
    <div class="c">{{ $created->format('d/m/Y H:i') }}</div>
    @if($o->group_order_id)
    <div class="c"><b>GROUP ORDER</b></div>
    @endif
    <div class="line"></div>

    @foreach($groups as $member => $details)
        @if($member !== '')
        <div class="member">» {{ $member }}</div>
        @endif
        @foreach($details as $d)
        <div class="item">
            <b>{{ $d->quantity }} x {{ $d->product->name ?? 'Item' }}</b>
            @if($d->variation)<div class="opt">{{ $d->variation }}</div>@endif
            @if($d->flavour)<div class="opt">Flavour: {{ $d->flavour }}</div>@endif
            @if($d->side)<div class="opt">Side: {{ $d->side }}</div>@endif
            @if($d->sauce)<div class="opt">Sauce: {{ $d->sauce }}</div>@endif
            @if($d->drink)<div class="opt">Drink: {{ $d->drink }}</div>@endif
            @if($d->removable)<div class="no">NO: {{ $d->removable }}</div>@endif
        </div>
        @endforeach
    @endforeach

    <div class="line"></div>
    <table>
        <tr><td>Subtotal</td><td class="r">£{{ number_format($o->total_price, 2) }}</td></tr>
        @if($o->discount > 0)
        <tr><td>Discount {{ $o->promo_code }}</td><td class="r">-£{{ number_format($o->discount, 2) }}</td></tr>
        @endif
        <tr><td>Delivery</td><td class="r">£{{ number_format($o->delivery_charge, 2) }}</td></tr>
        <tr><td class="big">TOTAL</td><td class="r big">£{{ number_format($o->grandTotal(), 2) }}</td></tr>
        <tr><td>Payment</td><td class="r">{{ strtoupper($o->payment_status) }}</td></tr>
    </table>
    <div class="line"></div>

    <div><b>{{ $o->customer->first_name ?? '' }} {{ $o->customer->last_name ?? '' }}</b></div>
    <div>{{ $o->customer->contact_no ?? '' }}</div>
    @if($o->address && $o->address != 'N/A')
    <div>{{ $o->address }}</div>
    @endif
    @if($o->post_code)
    <div><b>{{ $o->post_code }}</b></div>
    @endif
    <div class="line"></div>
    <div class="c">Thank you!</div>

    <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
</body>
</html>