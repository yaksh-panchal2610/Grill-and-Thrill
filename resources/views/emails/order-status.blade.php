<!DOCTYPE html>
<html>
<body style="margin:0;padding:0;background:#FFF8EE;font-family:Arial,Helvetica,sans-serif;color:#1C1917;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#FFF8EE;padding:24px 0;">
<tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="background:#FFFFFF;border-radius:16px;overflow:hidden;">
    <tr><td style="background:#1C1917;padding:22px 28px;color:#FFFFFF;font-size:20px;font-weight:bold;">🔥 Grill and Thrill</td></tr>
    <tr><td style="padding:28px;">
        <p style="margin:0 0 6px;color:#78716C;">Order #{{ $order->id }}</p>
        <h1 style="margin:0 0 12px;font-size:24px;">{{ $order->statusLabel() }}</h1>
        <p style="margin:0 0 22px;color:#57534E;">
            @switch($order->status)
                @case('preparing') Our grill is fired up and your food is being made fresh. @break
                @case('sent_to_delivery')
                    @if(strtolower((string) $order->delivery_method) == 'delivery') Your order is on its way to you. @else Your order is ready to collect from 18 Seven Ways Parade, Gants Hill. @endif
                    @break
                @case('completed') Enjoy your meal! Thanks for ordering with us. @break
                @case('cancelled') Your order has been cancelled. If you have questions, call us on 020 8551 4329. @break
                @default We've received your order.
            @endswitch
        </p>
        <a href="{{ URL::to('customer/order-details/'.$order->id) }}" style="background:#D9381E;color:#FFF;padding:12px 20px;border-radius:999px;text-decoration:none;font-weight:bold;">View order</a>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>