@extends('layouts.frontend.main')

@section('content')
@php
    $shareUrl = route('group.show', $group->code);
    $open = $group->isOpen();
@endphp

<section class="gt-page-head">
    <div class="gt-container">
        <nav aria-label="breadcrumb">
            <ol class="gt-crumbs">
                <li><a href="{{ URL::to('/') }}">Home</a></li>
                <li><a href="{{ route('group.intro') }}">Group order</a></li>
                <li aria-current="page">{{ $group->code }}</li>
            </ol>
        </nav>
        <h1 class="gt-page-head__title">{{ $group->title }}</h1>
        <p class="gt-page-head__sub">
            Hosted by {{ $group->host->first_name ?? 'a friend' }}
            @if($open && $group->expires_at) · open until {{ $group->expires_at->timezone('Europe/London')->format('D g:i A') }} @endif
        </p>
    </div>
</section>

<section class="gt-cart-page go-page">
    <div class="gt-container">

        @if(count($errors) > 0)
        <div class="alert alert-danger gt-alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif
        @if(session('success'))
        <div class="alert alert-success gt-alert">{{ session('success') }}</div>
        @endif
        @if(!$shopOpen)
        <div class="alert alert-warning gt-alert">{{ \App\Models\Setting::closedMessage() }}</div>
        @endif

        @if($group->status == 'ordered')
        <div class="go-share go-share--done">
            <strong>✅ This group order was placed{{ $order ? ' (order #'.$order->id.')' : '' }}.</strong>
            <span>Thanks everyone! The food is on the grill.</span>
        </div>
        @elseif($open)
        <!-- SHARE -->
        <div class="go-share">
            <div>
                <strong>Invite people</strong>
                <span>Anyone with this link can add their food.</span>
            </div>
            <div class="go-share__row">
                <input type="text" readonly value="{{ $shareUrl }}" id="go-link" aria-label="Group order link">
                <button type="button" class="gt-btn gt-btn--soft" onclick="goCopy()">Copy</button>
                <a class="gt-btn gt-btn--brand" target="_blank" rel="noopener"
                   href="https://wa.me/?text={{ rawurlencode('Join my Grill & Thrill group order 🍔 Add what you want here: '.$shareUrl) }}">WhatsApp</a>
            </div>
        </div>
        @endif

        <div class="gt-cart-layout">

            <!-- LEFT: JOIN or MENU -->
            <div>
                @if(!$member)
                <form method="post" action="{{ route('group.join', $group->code) }}" class="gt-co-card go-join">
                    @csrf
                    <h2>What's your name?</h2>
                    <p>So the kitchen knows whose food is whose.</p>
                    <input type="text" name="member_name" maxlength="30" required class="form-control" placeholder="e.g. Priya" value="{{ old('member_name') }}">
                    <button type="submit" class="gt-btn gt-btn--brand">Join group</button>
                </form>
                @elseif(!$open)
                <div class="gt-co-card"><p style="margin:0;">The bag is closed, so no more items can be added.</p></div>
                @else
                <p class="go-hello">Hi <strong>{{ $member['name'] }}</strong> 👋 Pick your food below. It goes into the group bag with your name.</p>

                @foreach($categories as $category)
                    @if(count($category->category_products))
                    <h2 class="go-cat">{{ $category->name }}</h2>
                    <div class="go-grid">
                        @foreach($category->category_products as $product)
                        @php $minPrice = $product->product_variations->min('price'); @endphp
                        <details class="go-card @if(!$product->in_stock) is-out @endif">
                            <summary>
                                <img src="{{ asset('images/product') }}/{{ $product->image }}" alt="" loading="lazy">
                                <span class="go-card__text">
                                    <strong>{{ $product->name }}</strong>
                                    <small>{{ $product->in_stock ? 'From £'.number_format($minPrice, 2) : 'Sold out' }}</small>
                                </span>
                                <span class="go-card__plus" aria-hidden="true">+</span>
                            </summary>

                            @if($product->in_stock)
                            <form method="post" action="{{ route('group.item.add', $group->code) }}" class="go-form">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">

                                <label>Size
                                    <select name="variation" required>
                                        @foreach($product->product_variations as $v)
                                        <option value="{{ $v->name }}" data-meal="{{ $v->type == 'meal' ? 1 : 0 }}">{{ $v->name }} – £{{ number_format($v->price, 2) }}</option>
                                        @endforeach
                                    </select>
                                </label>

                                @foreach(['flavour' => $product->product_flavours, 'side' => $product->product_sides, 'sauce' => $product->product_sauces] as $field => $options)
                                @if(count($options))
                                <label>{{ ucfirst($field) }}
                                    <select name="{{ $field }}" required>
                                        <option value="">Choose…</option>
                                        @foreach($options as $opt)<option value="{{ $opt->name }}">{{ $opt->name }}</option>@endforeach
                                    </select>
                                </label>
                                @endif
                                @endforeach

                                @if(count($product->product_drinks))
                                <label class="go-drink">Drink (meals)
                                    <select name="drink">
                                        <option value="">Choose…</option>
                                        @foreach($product->product_drinks as $opt)<option value="{{ $opt->name }}">{{ $opt->name }}</option>@endforeach
                                    </select>
                                </label>
                                @endif

                                @if(count($product->product_removables))
                                <fieldset>
                                    <legend>Leave out</legend>
                                    @foreach($product->product_removables as $opt)
                                    <label class="go-check"><input type="checkbox" name="removables[]" value="{{ $opt->name }}"> {{ $opt->name }}</label>
                                    @endforeach
                                </fieldset>
                                @endif

                                @if(count($product->allergenList()))
                                <p class="go-allergens">Contains: {{ implode(', ', $product->allergenList()) }}</p>
                                @endif

                                <div class="go-form__foot">
                                    <input type="number" name="quantity" value="1" min="1" max="20" aria-label="Quantity">
                                    <button type="submit" class="gt-btn gt-btn--brand">Add for {{ $member['name'] }}</button>
                                </div>
                                <div class="go-form__error" role="alert"></div>
                            </form>
                            @endif
                        </details>
                        @endforeach
                    </div>
                    @endif
                @endforeach
                @endif
            </div>

            <!-- RIGHT: LIVE BAG -->
            <aside class="gt-summary">
                <div class="gt-summary__card go-bag" id="go-bag" aria-live="polite">
                    @include('frontend.group._bag')
                </div>
            </aside>

        </div>
    </div>
</section>

@push('style')
<style>
    .go-share { display:flex; flex-wrap:wrap; gap:14px; justify-content:space-between; align-items:center; background:var(--gt-surface); border:1px solid var(--gt-line); border-radius:var(--gt-radius-sm); padding:16px 18px; margin-bottom:22px; box-shadow:var(--gt-shadow); }
    .go-share strong { display:block; }
    .go-share span { color:var(--gt-muted); font-size:14px; }
    .go-share--done { background:#EAF7EF; border-color:#BFE6CD; }
    .go-share__row { display:flex; gap:8px; flex-wrap:wrap; flex:1 1 360px; justify-content:flex-end; }
    .go-share__row input { flex:1 1 220px; min-width:0; border:1px solid var(--gt-line); border-radius:999px; padding:10px 16px; background:var(--gt-bg); font-size:14px; }
    .go-join { max-width:460px; }
    .go-join h2 { margin:0 0 4px; font-size:22px; }
    .go-join p { color:var(--gt-muted); }
    .go-join input { margin:10px 0 14px; }
    .go-hello { margin:0 0 14px; }
    .go-cat { font-size:20px; margin:22px 0 10px; }
    .go-grid { display:grid; gap:10px; }
    .go-card { background:var(--gt-surface); border:1px solid var(--gt-line); border-radius:var(--gt-radius-sm); overflow:hidden; }
    .go-card.is-out { opacity:.55; }
    .go-card summary { display:flex; gap:12px; align-items:center; padding:10px 14px; cursor:pointer; list-style:none; }
    .go-card summary::-webkit-details-marker { display:none; }
    .go-card summary img { width:54px; height:54px; object-fit:cover; border-radius:12px; flex:none; }
    .go-card__text { flex:1; display:flex; flex-direction:column; }
    .go-card__text small { color:var(--gt-muted); }
    .go-card__plus { width:32px; height:32px; border-radius:50%; background:var(--gt-brand); color:#FFF; display:grid; place-items:center; font-weight:700; transition:transform .2s; }
    .go-card[open] .go-card__plus { transform:rotate(45deg); }
    .go-form { padding:4px 14px 14px; display:grid; gap:10px; border-top:1px solid var(--gt-line); }
    .go-form label { display:grid; gap:4px; font-weight:600; font-size:14px; margin:0; }
    .go-form select, .go-form input[type=number] { border:1px solid var(--gt-line); border-radius:10px; padding:9px 10px; background:#FFF; font-weight:500; }
    .go-form fieldset { border:0; padding:0; margin:0; }
    .go-form legend { font-size:14px; font-weight:600; margin-bottom:4px; }
    .go-check { display:inline-flex !important; align-items:center; gap:6px; margin-right:12px !important; font-weight:500 !important; }
    .go-allergens { font-size:13px; color:var(--gt-muted); margin:0; }
    .go-form__foot { display:flex; gap:10px; }
    .go-form__foot input { width:76px; }
    .go-form__foot .gt-btn { flex:1; }
    .go-form__error { color:var(--gt-brand); font-size:14px; font-weight:600; }
    .go-bag__head { display:flex; justify-content:space-between; align-items:baseline; gap:8px; margin-bottom:10px; }
    .go-bag__head h2 { margin:0; font-size:20px; }
    .go-bag__head span { color:var(--gt-muted); font-size:13px; }
    .go-empty { color:var(--gt-muted); }
    .go-member { border-top:1px solid var(--gt-line); padding:10px 0; }
    .go-member__name { display:flex; align-items:center; gap:8px; font-weight:700; }
    .go-member__name em { color:var(--gt-muted); font-weight:500; font-style:normal; }
    .go-member__name strong { margin-left:auto; }
    .go-avatar { width:26px; height:26px; border-radius:50%; background:var(--gt-peach); color:var(--gt-brand); display:grid; place-items:center; font-size:13px; }
    .go-member ul { list-style:none; padding:0; margin:6px 0 0; }
    .go-member li { display:flex; gap:8px; align-items:flex-start; padding:4px 0; font-size:14px; }
    .go-item__qty { font-weight:700; }
    .go-item__info { flex:1; display:flex; flex-direction:column; }
    .go-item__info small { color:var(--gt-muted); }
    .go-remove { margin:0; }
    .go-remove button { border:0; background:var(--gt-cream); width:24px; height:24px; border-radius:50%; cursor:pointer; line-height:1; }
    .go-total { display:flex; justify-content:space-between; border-top:2px solid var(--gt-ink); padding:12px 0; margin-top:6px; font-size:17px; }
    .go-note { color:var(--gt-muted); font-size:14px; margin:10px 0 0; }
    .go-note--ok { color:var(--gt-green); font-weight:700; }
</style>
@endpush

@push('script')
<script>
    function goCopy() {
        var input = document.getElementById('go-link');
        input.select();
        (navigator.clipboard ? navigator.clipboard.writeText(input.value) : Promise.reject()).then(function () {
            if (window.gtToast) window.gtToast('Link copied ✅');
        }).catch(function () { document.execCommand('copy'); });
    }

    (function () {
        var bag = document.getElementById('go-bag');
        var token = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '';

        function send(form) {
            return fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: new FormData(form)
            }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); });
        }

        // Show the drink choice only for meal sizes
        document.querySelectorAll('.go-form').forEach(function (form) {
            var size = form.querySelector('select[name="variation"]');
            var drink = form.querySelector('.go-drink');
            function syncDrink() {
                if (!drink || !size) return;
                var meal = size.options[size.selectedIndex].getAttribute('data-meal') === '1';
                drink.style.display = meal ? '' : 'none';
                drink.querySelector('select').required = meal;
            }
            if (size) size.addEventListener('change', syncDrink);
            syncDrink();

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var err = form.querySelector('.go-form__error');
                err.textContent = '';
                send(form).then(function (res) {
                    if (res.ok && res.data.success) {
                        bag.innerHTML = res.data.html;
                        form.reset();
                        syncDrink();
                        form.closest('details').open = false;
                        if (window.gtToast) window.gtToast('Added to the group bag 🔥');
                    } else {
                        err.textContent = (res.data && (res.data.message || res.data.errors && Object.values(res.data.errors)[0])) || 'Could not add this item.';
                    }
                }).catch(function () { err.textContent = 'Network problem, please try again.'; });
            });
        });

        // Remove buttons (inside the live bag)
        bag.addEventListener('submit', function (e) {
            var form = e.target.closest('.go-remove');
            if (!form) return;
            e.preventDefault();
            send(form).then(function (res) { if (res.data && res.data.html) bag.innerHTML = res.data.html; });
        });

        // Live updates while people add food
        var lastStatus = @json($group->status);
        setInterval(function () {
            if (document.hidden) return;
            fetch(@json(route('group.bag', $group->code)), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.status !== lastStatus) { location.reload(); return; }
                    if (!bag.contains(document.activeElement)) bag.innerHTML = d.html;
                }).catch(function () {});
        }, 6000);
    })();
</script>
@endpush
@endsection