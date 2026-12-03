@extends('layouts.admin.main')
@section('content')

<section class="content-header">
    <h1>Sales reports <small>{{ $from->format('d M') }} – {{ $to->format('d M Y') }}</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ URL::to('dashboard') }}"><i class="fa fa-th-large"></i> Dashboard</a></li>
        <li class="active">Reports</li>
    </ol>
</section>

<section class="content">

    <form method="get" action="{{ URL::to('reports') }}" class="box" style="padding:16px;display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
        <div>
            <label for="from" style="display:block;">From</label>
            <input type="date" id="from" name="from" class="form-control" value="{{ $from->format('Y-m-d') }}">
        </div>
        <div>
            <label for="to" style="display:block;">To</label>
            <input type="date" id="to" name="to" class="form-control" value="{{ $to->format('Y-m-d') }}">
        </div>
        <button type="submit" class="gt-btn gt-btn--brand"><i class="fa fa-filter" aria-hidden="true"></i> Show</button>
        <a href="{{ URL::to('reports/export') }}?from={{ $from->format('Y-m-d') }}&to={{ $to->format('Y-m-d') }}" class="gt-btn gt-btn--soft">
            <i class="fa fa-download" aria-hidden="true"></i> Download CSV
        </a>
    </form>

    <div class="gt-stats">
        <div class="gt-stat gt-stat--hot" style="--i: 0">
            <span class="gt-stat__top"><span class="gt-stat__icon"><i class="fa fa-gbp" aria-hidden="true"></i></span></span>
            <span><span class="gt-stat__num">£{{ number_format($summary['revenue'], 2) }}</span><span class="gt-stat__label">Revenue</span></span>
        </div>
        <div class="gt-stat gt-stat--menu" style="--i: 1">
            <span class="gt-stat__top"><span class="gt-stat__icon"><i class="fa fa-shopping-bag" aria-hidden="true"></i></span></span>
            <span><span class="gt-stat__num">{{ $summary['orders'] }}</span><span class="gt-stat__label">Orders</span></span>
        </div>
        <div class="gt-stat gt-stat--cat" style="--i: 2">
            <span class="gt-stat__top"><span class="gt-stat__icon"><i class="fa fa-line-chart" aria-hidden="true"></i></span></span>
            <span><span class="gt-stat__num">£{{ number_format($summary['average'], 2) }}</span><span class="gt-stat__label">Average order</span></span>
        </div>
    </div>

    <p style="color:#57534E;margin:4px 0 18px;">
        Pickup: <strong>{{ $summary['pickup'] }}</strong> · Delivery: <strong>{{ $summary['delivery'] }}</strong> · Discounts given: <strong>£{{ number_format($summary['discounts'], 2) }}</strong>
    </p>

    <div class="row">
        <div class="col-md-6">
            <div class="box gt-orders-box">
                <div class="box-header with-border"><h3 class="box-title">By day</h3></div>
                <div class="box-body">
                    <table class="table table-hover gt-orders-table">
                        <thead><tr><th>Date</th><th>Orders</th><th>Revenue</th></tr></thead>
                        <tbody>
                            @forelse($daily as $day => $row)
                            <tr>
                                <td data-label="Date">{{ \Carbon\Carbon::parse($day)->format('D d M') }}</td>
                                <td data-label="Orders">{{ $row['orders'] }}</td>
                                <td data-label="Revenue">£{{ number_format($row['revenue'], 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3">No paid orders in these dates.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="box gt-orders-box">
                <div class="box-header with-border"><h3 class="box-title">Best sellers</h3></div>
                <div class="box-body">
                    <table class="table table-hover gt-orders-table">
                        <thead><tr><th>Product</th><th>Sold</th><th>Sales</th></tr></thead>
                        <tbody>
                            @forelse($topProducts as $row)
                            <tr>
                                <td data-label="Product">{{ $row->product->name ?? 'Deleted item' }}</td>
                                <td data-label="Sold">{{ $row->qty }}</td>
                                <td data-label="Sales">£{{ number_format($row->sales, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3">Nothing sold yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection