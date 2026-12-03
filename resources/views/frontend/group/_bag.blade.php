@php
    $byMember = $group->items->groupBy('member_name');
    $total = $group->total();
    $open = $group->isOpen();
@endphp
<div class="go-bag__head">
    <h2>Group bag</h2>
    <span>{{ $byMember->count() }} {{ $byMember->count() == 1 ? 'person' : 'people' }} · {{ $group->items->sum('quantity') }} items</span>
</div>

@if($group->items->isEmpty())
    <p class="go-empty">Nothing yet. Add the first dish from the menu 🍔</p>
@else
    @foreach($byMember as $name => $items)
    <div class="go-member">
        <div class="go-member__name">
            <span class="go-avatar">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
            {{ $name }}
            @if($member && $items->first()->member_token === $member['token'])<em>(you)</em>@endif
            <strong>£{{ number_format($items->sum(function ($i) { return $i->price * $i->quantity; }), 2) }}</strong>
        </div>
        <ul>
            @foreach($items as $item)
            <li>
                <span class="go-item__qty">{{ $item->quantity }}×</span>
                <span class="go-item__info">
                    {{ $item->product->name ?? 'Item' }}
                    @if(count($item->options()))<small>{{ implode(' · ', $item->options()) }}</small>@endif
                </span>
                <span class="go-item__price">£{{ number_format($item->price * $item->quantity, 2) }}</span>
                @if($open && ($isHost || ($member && $item->member_token === $member['token'])))
                <form method="post" action="{{ route('group.item.remove', [$group->code, $item->id]) }}" class="go-remove">
                    @csrf
                    <button type="submit" aria-label="Remove">&times;</button>
                </form>
                @endif
            </li>
            @endforeach
        </ul>
    </div>
    @endforeach
@endif

<div class="go-total">
    <span>Total (before delivery)</span>
    <strong>£{{ number_format($total, 2) }}</strong>
</div>

@if($group->status == 'ordered')
    <p class="go-note go-note--ok">✅ Ordered and paid. The kitchen has it!</p>
@elseif($isHost)
    @if($group->status == 'locked')
        <p class="go-note">🔒 Locked for payment. Nobody can change the bag now.</p>
        <a href="{{ route('checkout') }}" class="gt-btn gt-btn--brand gt-btn--block">Continue to payment</a>
        <form method="post" action="{{ route('group.reopen', $group->code) }}" style="margin-top:10px;">
            @csrf
            <button type="submit" class="gt-btn gt-btn--soft gt-btn--block">Re-open so people can add more</button>
        </form>
    @else
        <form method="post" action="{{ route('group.checkout', $group->code) }}" onsubmit="return confirm('Lock the bag and pay for everyone?');">
            @csrf
            <button type="submit" class="gt-btn gt-btn--brand gt-btn--block" @if($group->items->isEmpty()) disabled @endif>
                Lock bag &amp; pay £{{ number_format($total, 2) }}
            </button>
        </form>
        <p class="go-note">You pay once for everyone. Delivery and promo codes are added at checkout.</p>
    @endif
@else
    @if($group->status == 'locked')
        <p class="go-note">🔒 {{ $group->host->first_name ?? 'The host' }} is paying now. The bag is locked.</p>
    @elseif(!$open)
        <p class="go-note">This group order has expired.</p>
    @else
        <p class="go-note">{{ $group->host->first_name ?? 'The host' }} will pay for the whole group. Just add your food!</p>
    @endif
@endif