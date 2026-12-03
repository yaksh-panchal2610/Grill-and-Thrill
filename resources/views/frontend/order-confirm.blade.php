@extends('layouts.frontend.main')

@section('content')

<section class="gt-confirm">
    <div class="gt-container">
        <div class="gt-confirm__card">

            <div class="gt-check" aria-hidden="true">
                <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
            </div>

            <h1 class="gt-confirm__title">Thank you, your order is in! 🔥</h1>
            @if(!empty($order))
            <p class="gt-confirm__text" style="font-size:18px;margin-bottom:4px;"><strong>Order #{{ $order->id }}</strong> · £{{ number_format($order->grandTotal(), 2) }} · {{ $order->delivery_method }}</p>
            @endif

            <p class="gt-confirm__text">
                Your order has been confirmed. You can check the order status in your
                <a href="{{ URL::to('customer/dashboard') }}">dashboard</a>.
            </p>

            @php
                $gtStatus = !empty($order) ? $order->status : 'new';
                $gtIsDelivery = !empty($order) && strtolower((string) $order->delivery_method) == 'delivery';
                $gtStep = ['new' => 0, 'preparing' => 1, 'sent_to_delivery' => 2, 'completed' => 3][$gtStatus] ?? 0;
                $gtState = function ($i) use ($gtStep) {
                    if ($i < $gtStep || $gtStep == 3) return 'is-done';
                    return $i == $gtStep ? 'is-now' : '';
                };
            @endphp

            @if($gtStatus == 'cancelled')
            <p class="gt-confirm__text" style="color:#B42318;font-weight:700;">This order was cancelled. Please call us on 020 8551 4329.</p>
            @else
            <ol class="gt-confirm__steps" aria-label="Order progress" id="gt-confirm-steps">
                <li class="{{ $gtState(0) }}" style="--i: 0">
                    <span>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                    </span>
                    Order placed
                </li>
                <li class="{{ $gtState(1) }}" style="--i: 1">
                    <span>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22c4 0 7-3 7-7 0-4-3-6-4-9-1 2-2 3-3 3 0-3-1-5-3-7-1 4-4 7-4 13 0 4 3 7 7 7z"/></svg>
                    </span>
                    Being grilled
                </li>
                <li class="{{ $gtState(2) }}" style="--i: 2">
                    <span>
                        @if($gtIsDelivery)
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="7" width="13" height="10" rx="1"/><path d="M14 10h4l3 3v4h-7z"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg>
                        @else
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18M16 10a4 4 0 0 1-8 0"/></svg>
                        @endif
                    </span>
                    {{ $gtIsDelivery ? 'On its way' : 'Ready to collect' }}
                </li>
            </ol>
            @endif

            <div class="gt-confirm__actions">
                <a href="{{ !empty($order) ? URL::to('customer/order-details/'.$order->id) : URL::to('customer/dashboard') }}" class="gt-btn gt-btn--brand">
                    Track your order
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
                <a href="{{ URL::to('/') }}#menu-8" class="gt-btn gt-btn--soft">Back to menu</a>
            </div>

            <p class="gt-confirm__help">Questions about your order? Call <a href="tel:02085514329">020 8551 4329</a></p>

        </div>
    </div>
</section>


@push('style')
<style>
    .gt-confirm__steps li.is-now { color: var(--gt-brand); border-color: var(--gt-brand); background: #FFF4EF; }
    .gt-confirm__steps li.is-now span { background: var(--gt-brand); color: #FFFFFF; animation: gtPulse 1.6s ease-in-out infinite; }
    @keyframes gtPulse { 0%, 100% { box-shadow: 0 0 0 0 rgba(217, 56, 30, .35); } 50% { box-shadow: 0 0 0 8px rgba(217, 56, 30, 0); } }
</style>
@endpush

@if(!empty($order) && !in_array($order->status, ['completed', 'cancelled']))
@push('script')
<script>
    // Live status: reload this page when the kitchen moves the order on.
    (function () {
        var current = @json($order->status);
        setInterval(function () {
            fetch(@json(URL::to('customer/order-status/'.$order->id)), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) { if (d && d.status && d.status !== current) location.reload(); })
                .catch(function () {});
        }, 15000);
    })();
</script>
@endpush
@endif

@endsection