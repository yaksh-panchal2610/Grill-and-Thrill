@php $o = $order; @endphp
<!DOCTYPE html>
<html>
<body style="margin:0;padding:0;background:#FFF8EE;font-family:Arial,Helvetica,sans-serif;color:#1C1917;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#FFF8EE;padding:24px 0;">
<tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="background:#FFFFFF;border-radius:16px;overflow:hidden;">
    <tr><td style="background:#1C1917;padding:22px 28px;color:#FFFFFF;font-size:20px;font-weight:bold;">
        🔥 Grill and Thrill
    </td></tr>
    <tr><td style="padding:28px;">
        @if($forAdmin)
            <h1 style="margin:0 0 8px;font-size:22px;">New order #{{ $o->id }}</h1>
            <p style="margin:0 0 18px;color:#57534E;">
                {{ $o->customer->first_name ?? '' }} {{ $o->customer->last_name ?? '' }} ·
                {{ $o->delivery_method }} · {{ $o->customer->contact_no ?? '' }}
            </p>
        @else
            <h1 style="margin:0 0 8px;font-size:22px;">Thanks {{ $o->customer->first_name ?? '' }}, your order is in!</h1>
            <p style="margin:0 0 18px;color:#57534E;">Order #{{ $o->id }} · {{ $o->delivery_method }}. We'll email you when it moves to the next step.</p>
        @endif

        <table width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #EEE;">
            @foreach($o->order_details as $d)
            <tr>
                <td style="padding:10px 0;border-bottom:1px solid #EEE;">
                    <strong>{{ $d->quantity }}× {{ $d->product->name ?? 'Item' }}</strong>
                    @if($d->member_name)<span style="color:#D9381E;"> · for {{ $d->member_name }}</span>@endif
                    <br><span style="color:#78716C;font-size:13px;">{{ implode(' · ', array_filter([$d->variation, $d->flavour, $d->side, $d->sauce, $d->drink, $d->removable ? 'No '.$d->removable : null])) }}</span>
                </td>
                <td align="right" style="padding:10px 0;border-bottom:1px solid #EEE;white-space:nowrap;">£{{ number_format($d->price * $d->quantity, 2) }}</td>
            </tr>
            @endforeach
            <tr><td style="padding:8px 0;color:#57534E;">Subtotal</td><td align="right">£{{ number_format($o->total_price, 2) }}</td></tr>
            @if($o->discount > 0)
            <tr><td style="padding:4px 0;color:#2F9E5B;">Discount ({{ $o->promo_code }})</td><td align="right" style="color:#2F9E5B;">−£{{ number_format($o->discount, 2) }}</td></tr>
            @endif
            <tr><td style="padding:4px 0;color:#57534E;">Delivery</td><td align="right">£{{ number_format($o->delivery_charge, 2) }}</td></tr>
            <tr><td style="padding:10px 0;font-size:18px;font-weight:bold;">Total</td><td align="right" style="font-size:18px;font-weight:bold;">£{{ number_format($o->grandTotal(), 2) }}</td></tr>
        </table>

        @if($o->address && $o->address != 'N/A')
        <p style="margin:18px 0 0;color:#57534E;"><strong>Address:</strong> {{ $o->address }} {{ $o->post_code }}</p>
        @endif

        @if($forAdmin)
        <p style="margin:24px 0 0;"><a href="{{ URL::to('order/'.$o->id) }}" style="background:#D9381E;color:#FFF;padding:12px 20px;border-radius:999px;text-decoration:none;font-weight:bold;">Open order</a></p>
        @else
        <p style="margin:24px 0 0;"><a href="{{ URL::to('customer/order-details/'.$o->id) }}" style="background:#D9381E;color:#FFF;padding:12px 20px;border-radius:999px;text-decoration:none;font-weight:bold;">Track your order</a></p>
        @endif
    </td></tr>
    <tr><td style="padding:16px 28px;background:#FAF5EE;color:#78716C;font-size:12px;">
        Grill and Thrill · 18 Seven Ways Parade, Gants Hill, Ilford IG2 6JX · 020 8551 4329
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>