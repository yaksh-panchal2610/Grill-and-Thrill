@extends('layouts.admin.main')
@section('content')

<section class="content-header">
    <h1>Promo codes <small>{{ count($promos) }} total</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ URL::to('dashboard') }}"><i class="fa fa-th-large"></i> Dashboard</a></li>
        <li class="active">Promo codes</li>
    </ol>
</section>

<section class="content">
    <div class="row">
        <div class="col-xs-12">
            <div class="box gt-orders-box">
                @include('admin._flash')

                <div class="box-header with-border">
                    <h3 class="box-title">Discount codes</h3>
                    <a href="{{ URL::to('promo-code/create') }}" class="gt-btn gt-btn--brand gt-box-head-btn">
                        <i class="fa fa-plus" aria-hidden="true"></i> New code
                    </a>
                </div>

                <div class="box-body">
                    @if(count($promos) == 0)
                    <p style="padding:12px 4px;color:#57534E;">No promo codes yet. Try <strong>WELCOME10</strong> for 10% off first orders.</p>
                    @else
                    <table class="table table-hover gt-orders-table">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Discount</th>
                                <th>Min. order</th>
                                <th>Used</th>
                                <th>Expires</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($promos as $promo)
                            <tr>
                                <td data-label="Code"><strong>{{ $promo->code }}</strong></td>
                                <td data-label="Discount">{{ $promo->label() }}</td>
                                <td data-label="Min. order">£{{ number_format($promo->min_order, 2) }}</td>
                                <td data-label="Used">{{ $promo->used_count }}{{ $promo->max_uses ? ' / '.$promo->max_uses : '' }}</td>
                                <td data-label="Expires">{{ $promo->expires_at ? $promo->expires_at->format('d M Y') : 'Never' }}</td>
                                <td data-label="Status"><span class="gt-onoff @if($promo->status == 'active') is-on @endif">{{ $promo->status }}</span></td>
                                <td data-label="Action">
                                    <div class="gt-acts">
                                        <a href="{{ URL::to('promo-code/'.$promo->id.'/edit') }}" class="gt-act gt-act--view"><i class="fa fa-pencil" aria-hidden="true"></i> Edit</a>
                                        <form method="post" action="{{ URL::to('promo-code/'.$promo->id) }}" style="display:inline;" onsubmit="return confirm('Delete {{ $promo->code }}?');">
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