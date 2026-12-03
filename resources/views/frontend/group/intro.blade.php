@extends('layouts.frontend.main')

@section('content')
<section class="gt-page-head">
    <div class="gt-container">
        <nav aria-label="breadcrumb">
            <ol class="gt-crumbs">
                <li><a href="{{ URL::to('/') }}">Home</a></li>
                <li aria-current="page">Group order</li>
            </ol>
        </nav>
        <h1 class="gt-page-head__title">Group order 👥</h1>
        <p class="gt-page-head__sub">One link, everyone picks their own food, one payment.</p>
    </div>
</section>

<section class="gt-cart-page">
    <div class="gt-container" style="max-width:760px;">

        @if(count($errors) > 0)
        <div class="alert alert-danger gt-alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif

        <ol style="list-style:none;padding:0;margin:0 0 28px;display:grid;gap:14px;">
            <li class="gt-co-card"><strong>1. Start a group</strong><br><span style="color:var(--gt-muted);">Give it a name like "Office lunch" or "Friday movie night".</span></li>
            <li class="gt-co-card"><strong>2. Share the link</strong><br><span style="color:var(--gt-muted);">Send it on WhatsApp. Friends add their own food with just their name, no account needed.</span></li>
            <li class="gt-co-card"><strong>3. Pay once</strong><br><span style="color:var(--gt-muted);">When everyone is done, lock the bag and pay. The kitchen packs each person's food with their name.</span></li>
        </ol>

        @if(!$shopOpen)
            <div class="alert alert-warning gt-alert">{{ \App\Models\Setting::closedMessage() }}</div>
        @elseif($customer)
            <form method="post" action="{{ route('group.start') }}" class="gt-co-card">
                @csrf
                <label for="title" class="gt-field__label">Name your group (optional)</label>
                <input type="text" id="title" name="title" maxlength="60" class="form-control" placeholder="Office lunch" style="margin-bottom:14px;">
                <button type="submit" class="gt-btn gt-btn--brand gt-btn--block">Start group order</button>
            </form>
        @else
            <div class="gt-co-card" style="text-align:center;">
                <p style="margin:0 0 14px;">The host needs an account because they pay for the group.</p>
                <a href="{{ route('customer.login.basic') }}" class="gt-btn gt-btn--brand">Log in to start</a>
                <a href="{{ route('registration') }}" class="gt-btn gt-btn--soft">Create account</a>
                <p style="margin:14px 0 0;color:var(--gt-muted);font-size:14px;">Joining a friend's group? Just open the link they sent you.</p>
            </div>
        @endif
    </div>
</section>
@endsection