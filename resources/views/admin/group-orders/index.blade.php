@extends('layouts.admin.main')
@section('content')

<section class="content-header">
    <h1>Group orders <small>Shared bags</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ URL::to('dashboard') }}"><i class="fa fa-th-large"></i> Dashboard</a></li>
        <li class="active">Group orders</li>
    </ol>
</section>

<section class="content">
    <div class="row">
        <div class="col-xs-12">
            <div class="box gt-orders-box">
                <div class="box-header with-border">
                    <h3 class="box-title">Latest group orders</h3>
                </div>
                <div class="box-body">
                    @if(count($groups) == 0)
                    <p style="padding:12px 4px;color:#57534E;">No group orders yet. Customers start one from <strong>{{ URL::to('group-order') }}</strong>.</p>
                    @else
                    <table class="table table-hover gt-orders-table">
                        <thead>
                            <tr><th>Code</th><th>Name</th><th>Host</th><th>People</th><th>Items</th><th>Value</th><th>Status</th><th>Order</th></tr>
                        </thead>
                        <tbody>
                            @foreach($groups as $g)
                            <tr>
                                <td data-label="Code"><strong>{{ $g->code }}</strong></td>
                                <td data-label="Name">{{ $g->title }}</td>
                                <td data-label="Host">{{ $g->host->first_name ?? '' }} {{ $g->host->last_name ?? '' }}</td>
                                <td data-label="People">{{ $g->items->pluck('member_name')->unique()->count() }}</td>
                                <td data-label="Items">{{ $g->items->sum('quantity') }}</td>
                                <td data-label="Value">£{{ number_format($g->total(), 2) }}</td>
                                <td data-label="Status"><span class="gt-onoff @if($g->status == 'ordered') is-on @endif">{{ $g->isOpen() ? 'open' : ($g->status == 'open' ? 'expired' : $g->status) }}</span></td>
                                <td data-label="Order">
                                    @if(isset($orders[$g->id]))
                                    <a href="{{ URL::to('order/'.$orders[$g->id]->id) }}" class="gt-act gt-act--view">#{{ $orders[$g->id]->id }}</a>
                                    @else
                                    —
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection