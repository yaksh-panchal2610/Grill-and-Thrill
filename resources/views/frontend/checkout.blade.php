@extends('layouts.frontend.main')

@section('content')

@php
    $total_price = $quote['subtotal'];
    $isDelivery = old('delivery_method') == 'Delivery';
@endphp

<!-- PAGE HEADER -->
<section class="gt-page-head">
    <div class="gt-container">
        <nav aria-label="breadcrumb">
            <ol class="gt-crumbs">
                <li><a href="{{ URL::to('/') }}">Home</a></li>
                <li><a href="{{ route('cart.index') }}">Cart</a></li>
                <li aria-current="page">Checkout</li>
            </ol>
        </nav>
        <h1 class="gt-page-head__title">Checkout</h1>

        <ol class="gt-steps" aria-label="Checkout progress">
            <li class="is-done"><span>✓</span> Bag</li>
            <li class="is-current" aria-current="step"><span>2</span> Details</li>
            <li><span>3</span> Payment</li>
        </ol>
    </div>
</section>

<!-- CHECKOUT -->
<section id="cart-1" class="gt-cart-page gt-checkout">
    <div class="gt-container">

        @if(count($errors) > 0)
        <div class="alert alert-danger gt-alert" role="alert">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
        @endif

        @csrf
        <input type="hidden" id="update_product_cart_url" value="{{ URL::to('update-product-cart') }}">

        <form action="{{ route('payment') }}" method="POST">
            @csrf
            <div class="gt-cart-layout">

                <!-- LEFT: DETAILS -->
                <div class="gt-co-steps">

                    <!-- Your details -->
                    <div class="gt-co-card" style="--i: 0">
                        <div class="gt-co-card__head">
                            <span class="gt-co-card__num">1</span>
                            <h2>Your details</h2>
                        </div>
                        <ul class="gt-co-info">
                            <li>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                                <span><small>Name</small>{{ $customer->first_name.' '.$customer->last_name }}</span>
                            </li>
                            <li>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/></svg>
                                <span><small>Email</small>{{ $customer->email }}</span>
                            </li>
                            <li>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>
                                <span><small>Contact no</small>{{ $customer->contact_no }}</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Delivery method -->
                    <div class="gt-co-card" style="--i: 1">
                        <div class="gt-co-card__head">
                            <span class="gt-co-card__num">2</span>
                            <h2>How would you like it?</h2>
                        </div>

                        <div class="gt-options">
                            <label for="pickId" class="gt-option">
                                <input type="radio" name="delivery_method" @if(old('delivery_method') !='Delivery' ) checked @endif value="Pickup" id="pickId" onclick="deliverySelected('Pickup')">
                                <span class="gt-option__icon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18M16 10a4 4 0 0 1-8 0"/></svg>
                                </span>
                                <span class="gt-option__text">
                                    <strong>Pickup</strong>
                                    <small>18, Seven Ways Parade, Gants Hill, Ilford IG2 6JX</small>
                                </span>
                                <span class="gt-option__tag">Free</span>
                            </label>

                            @if($deliveryAvailable)
                            <label for="deliverId" class="gt-option">
                                <input type="radio" name="delivery_method" @if($isDelivery) checked @endif value="Delivery" id="deliverId" onclick="deliverySelected('Delivery')">
                                <span class="gt-option__icon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="7" width="13" height="10" rx="1"/><path d="M14 10h4l3 3v4h-7z"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg>
                                </span>
                                <span class="gt-option__text">
                                    <strong>Delivery</strong>
                                    <small>Enter your postcode to see the delivery charge</small>
                                </span>
                            </label>
                            @endif
                        </div>

                        <div id="address_div" style="@if(!$isDelivery) display: none; @endif ">
                            <div class="gt-field">
                                <label for="gt-postcode" class="gt-field__label">Postcode</label>
                                <input type="text" id="gt-postcode" name="post_code" class="form-control" maxlength="10" autocomplete="postal-code" placeholder="IG2 6JX" style="text-transform:uppercase;max-width:220px;" value="{{ old('post_code', $customer->post_code) }}">
                                <span class="gt-field__error" id="postcode_error" role="alert">@error('post_code')<strong>{{ $message }}</strong>@enderror</span>
                            </div>
                            <div class="gt-field">
                                <label for="gt-address" class="gt-field__label">Delivery address</label>
                                <textarea id="gt-address" name="address" class="form-control message" rows="3" placeholder="House number and street">{{ old('address', $customer->address) }}</textarea>
                                @error('address')
                                <span class="gt-field__error" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Payment -->
                    <div class="gt-co-card" style="--i: 2">
                        <div class="gt-co-card__head">
                            <span class="gt-co-card__num">3</span>
                            <h2>Payment</h2>
                        </div>

                        <div class="gt-options">
                            <label for="stripe" class="gt-option">
                                <input type="radio" name="payment_type" checked="checked" value="stripe" id="stripe">
                                <span class="gt-option__icon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></svg>
                                </span>
                                <span class="gt-option__text">
                                    <strong>Card payment</strong>
                                    <small>Secure checkout powered by Stripe</small>
                                </span>
                                <span class="gt-option__lock" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                </span>
                            </label>
                        </div>
                    </div>

                </div>

                <!-- RIGHT: SUMMARY -->
                <aside class="gt-summary">
                    <div class="gt-summary__card">
                        <h2 class="gt-summary__title">Your order</h2>

                        <ul class="gt-mini-items" id="myTable">
                            @if($cartItems)
                            @foreach ($cartItems as $key => $item)
                            <li class="gt-mini-item">
                                <span class="gt-mini-item__img">
                                    <img src="{{ asset('images/product') }}/{{ ($item->attributes['image']?$item->attributes['image']:asset('testo/images/menu/burger-07.png')) }}" alt="">
                                    <em>{{ $item->quantity }}</em>
                                </span>
                                <span class="gt-mini-item__info">
                                    <strong>{{ $item->name }}</strong>
                                    <small>
                                        @php $opts = []; @endphp
                                        @foreach ($item->attributes as $attrKey => $attribute)
                                        @if($attribute != '' && in_array($attrKey, ['variation', 'flavour', 'side', 'sauce', 'drink']))
                                        @php $opts[] = $attribute; @endphp
                                        @endif
                                        @endforeach
                                        @if(!empty($item->attributes['member']))<b style="color:var(--gt-brand);">{{ $item->attributes['member'] }}</b> · @endif
                                        {{ implode(' · ', $opts) }}
                                    </small>
                                </span>
                                <span class="gt-mini-item__price">£<span id="productPriceTotal">{{ number_format($item->quantity * $item->price, 2, '.', '') }}</span></span>
                            </li>
                            @endforeach
                            @endif
                        </ul>

                        <!-- Promo code -->
                        <div class="gt-promo" style="margin:14px 0;">
                            <label for="gt-promo-input" class="gt-field__label">Promo code</label>
                            <div style="display:flex;gap:8px;">
                                <input type="text" id="gt-promo-input" class="form-control" maxlength="40" placeholder="WELCOME10" style="text-transform:uppercase;" value="{{ $quote['promo'] ? $quote['promo']->code : '' }}">
                                <button type="button" class="gt-btn gt-btn--soft" id="gt-promo-btn" onclick="applyPromo()">{{ $quote['promo'] ? 'Remove' : 'Apply' }}</button>
                            </div>
                            <small id="gt-promo-msg" style="display:block;margin-top:6px;font-weight:600;color:{{ $quote['promo'] ? 'var(--gt-green)' : 'var(--gt-brand)' }};">
                                {{ $quote['promo'] ? $quote['promo']->code.' applied: '.$quote['promo']->label() : '' }}
                            </small>
                        </div>

                        <dl class="gt-summary__rows">
                            <div><dt>Subtotal</dt><dd>£<span id="sub_total">{{ number_format($quote['subtotal'], 2, '.', '') }}</span></dd></div>
                            <div id="discount_row" style="@if($quote['discount'] <= 0) display:none; @endif color:var(--gt-green);"><dt>Discount</dt><dd>−£<span id="discount">{{ number_format($quote['discount'], 2, '.', '') }}</span></dd></div>
                            <div><dt>Delivery charge</dt><dd>£<span id="delivery_charge">{{ number_format($quote['delivery_charge'], 2, '.', '') }}</span></dd></div>
                            <div class="gt-summary__total"><dt>Total</dt><dd>£<span id="grand_total">{{ number_format($quote['total'], 2, '.', '') }}</span></dd></div>
                        </dl>

                        <button type="submit" class="gt-btn gt-btn--brand gt-btn--block">
                            Continue to secure payment
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </button>

                        <p class="gt-summary__note">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            Payments are encrypted and processed by Stripe
                        </p>
                    </div>
                </aside>

            </div>

            <!-- MOBILE PAY BAR -->
            <div class="gt-mbar">
                <div class="gt-mbar__total">
                    <small>Total</small>
                    <strong>£<span id="gt-mbar-total">{{ number_format($quote['total'], 2, '.', '') }}</span></strong>
                </div>
                <button type="submit" class="gt-btn gt-btn--brand">Pay securely</button>
            </div>
        </form>

    </div>
</section>

@push('script')
<script>
    // Prices always come from the server (same maths as the payment step).
    var gtQuoteUrl = @json(route('checkout.quote'));
    var gtCsrf = $('meta[name="csrf-token"]').attr('content');

    function currentMethod() {
        return $('input[name="delivery_method"]:checked').val() || 'Pickup';
    }

    function refreshQuote(extra) {
        var data = $.extend({
            delivery_method: currentMethod(),
            post_code: $('#gt-postcode').val()
        }, extra || {});

        return $.ajax({
            type: 'POST',
            url: gtQuoteUrl,
            data: data,
            headers: { 'X-CSRF-TOKEN': gtCsrf },
            dataType: 'json'
        }).done(function (q) {
            $('#sub_total').text(q.subtotal);
            $('#discount').text(q.discount);
            $('#discount_row').toggle(parseFloat(q.discount) > 0);
            $('#delivery_charge').text(q.delivery_charge);
            $('#grand_total').text(q.total);

            if (currentMethod() == 'Delivery' && $('#gt-postcode').val()) {
                $('#postcode_error').html(q.delivery_error ? '<strong>' + q.delivery_error + '</strong>' : '');
            } else {
                $('#postcode_error').html('');
            }

            var msg = $('#gt-promo-msg');
            if (q.promo_code) {
                msg.css('color', 'var(--gt-green)').text(q.promo_code + ' applied: ' + q.promo_label);
                $('#gt-promo-btn').text('Remove');
            } else {
                msg.css('color', 'var(--gt-brand)').text(q.promo_error || '');
                $('#gt-promo-btn').text('Apply');
            }
        });
    }

    function applyPromo() {
        var hasCode = $('#gt-promo-btn').text().trim() == 'Remove';
        if (hasCode) {
            $('#gt-promo-input').val('');
            refreshQuote({ promo_code: '' });
        } else {
            refreshQuote({ promo_code: $('#gt-promo-input').val() });
        }
    }

    $('#gt-promo-input').on('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); applyPromo(); }
    });

    var gtPostcodeTimer;
    $('#gt-postcode').on('input', function () {
        clearTimeout(gtPostcodeTimer);
        gtPostcodeTimer = setTimeout(refreshQuote, 500);
    });

    function deliverySelected(method) {
        if (method == 'Pickup') {
            $("#address_div").hide("slow");
        } else {
            $("#address_div").show("slow");
        }
        refreshQuote();
    }

    $(document).ready(function () { refreshQuote(); });

    function updateCartQuantity(uniqueId) {
        var updatedQuantity = $('#quantity-' + uniqueId).val();
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        $.ajax({
            type: 'GET',
            url: $('#update_product_cart_url').val() + '/' + uniqueId + '/' + updatedQuantity,
            dataType: 'json',
            contentType: false,
            cache: false,
            processData: false,
            beforeSend: function(xhr, formProductId) {},
            success: function(response) {
                location.reload();
            },
            error: function(xhr, status, error) {}
        })
    }

    (function () {
        var source = document.getElementById('grand_total');
        var target = document.getElementById('gt-mbar-total');
        if (!source || !target) return;
        var sync = function () { target.textContent = source.textContent; };
        sync();
        new MutationObserver(sync).observe(source, { childList: true, characterData: true, subtree: true });
    })();
</script>
@endpush
@endsection