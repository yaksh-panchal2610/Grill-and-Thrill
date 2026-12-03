@extends('layouts.admin.main')
@section('content')

<section class="content-header">
    <h1>Delivery zones <small>{{ count($zones) }} total</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ URL::to('dashboard') }}"><i class="fa fa-th-large"></i> Dashboard</a></li>
        <li class="active">Delivery zones</li>
    </ol>
</section>

<section class="content">
    <div class="row">
        <div class="col-xs-12">
            <div class="box gt-orders-box">
                @include('admin._flash')

                <div class="box-header with-border">
                    <h3 class="box-title">Where we deliver</h3>
                    <a href="{{ URL::to('delivery-zone/create') }}" class="gt-btn gt-btn--brand gt-box-head-btn">
                        <i class="fa fa-plus" aria-hidden="true"></i> Add zone
                    </a>
                </div>

                <div class="box-body">
                    @if(count($zones) == 0)
                    <p style="padding:12px 4px;color:#57534E;">No zones yet, so customers only see <strong>Pickup</strong> at checkout. Add a zone (like <strong>IG2</strong>) to turn on delivery.</p>
                    @else
                    <table class="table table-hover gt-orders-table">
                        <thead>
                            <tr>
                                <th>Postcode</th>
                                <th>Delivery charge</th>
                                <th>Minimum order</th>
                                <th>Free delivery over</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($zones as $zone)
                            <tr>
                                <td data-label="Postcode"><strong>{{ $zone->postcode_prefix }}</strong></td>
                                <td data-label="Charge">£{{ number_format($zone->delivery_charge, 2) }}</td>
                                <td data-label="Minimum">£{{ number_format($zone->min_order, 2) }}</td>
                                <td data-label="Free over">{{ $zone->free_over !== null ? '£'.number_format($zone->free_over, 2) : '—' }}</td>
                                <td data-label="Status"><span class="gt-onoff @if($zone->status == 'active') is-on @endif">{{ $zone->status }}</span></td>
                                <td data-label="Action">
                                    <div class="gt-acts">
                                        <a href="{{ URL::to('delivery-zone/'.$zone->id.'/edit') }}" class="gt-act gt-act--view"><i class="fa fa-pencil" aria-hidden="true"></i> Edit</a>
                                        <form method="post" action="{{ URL::to('delivery-zone/'.$zone->id) }}" style="display:inline;" onsubmit="return confirm('Delete this zone?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="gt-act gt-act--view"><i class="fa fa-trash" aria-hidden="true"></i> Delete</button>
                                        </form>
                                    </div>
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