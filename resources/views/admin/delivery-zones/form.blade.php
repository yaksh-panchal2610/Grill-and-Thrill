@extends('layouts.admin.main')
@section('content')

<section class="content-header">
    <h1>Delivery zone <small>{{ $zone->exists ? 'Edit' : 'Add new' }}</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ URL::to('dashboard') }}"><i class="fa fa-th-large"></i> Dashboard</a></li>
        <li><a href="{{ URL::to('delivery-zone') }}">Delivery zones</a></li>
        <li class="active">{{ $zone->exists ? 'Edit' : 'Add' }}</li>
    </ol>
</section>

<section class="content">
    <div class="gt-form-grid">
        <div class="box gt-form-card">
            <div class="box-header with-border">
                <h3 class="box-title">{{ $zone->exists ? 'Edit zone '.$zone->postcode_prefix : 'Add delivery zone' }}</h3>
            </div>

            @include('admin._flash')

            <form method="post" action="{{ $zone->exists ? URL::to('delivery-zone/'.$zone->id) : URL::to('delivery-zone') }}">
                @csrf
                @if($zone->exists) @method('PUT') @endif
                <div class="box-body">
                    <div class="form-group">
                        <label for="postcode_prefix">Postcode (first part)</label>
                        <input type="text" class="form-control" id="postcode_prefix" name="postcode_prefix" maxlength="4" placeholder="IG2" style="text-transform:uppercase;" value="{{ old('postcode_prefix', $zone->postcode_prefix) }}" required>
                        <p class="help-block">e.g. <b>IG2</b> covers IG2 6JX, IG2 7AB… Use just <b>IG</b> to cover the whole IG area. An exact match (IG2) wins over an area (IG).</p>
                    </div>
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="delivery_charge">Delivery charge (£)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="delivery_charge" name="delivery_charge" value="{{ old('delivery_charge', $zone->delivery_charge) }}" required>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="min_order">Minimum order (£)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="min_order" name="min_order" value="{{ old('min_order', $zone->min_order) }}" required>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="free_over">Free delivery over (£)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="free_over" name="free_over" placeholder="Leave empty = never free" value="{{ old('free_over', $zone->free_over) }}">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label style="display:block;">Status</label>
                        <div class="gt-switch" role="radiogroup" aria-label="Status">
                            <label><input type="radio" name="status" value="active" @if(old('status', $zone->status) == 'active') checked @endif> <i class="fa fa-check-circle" aria-hidden="true"></i> Active</label>
                            <label><input type="radio" name="status" value="inactive" @if(old('status', $zone->status) == 'inactive') checked @endif> <i class="fa fa-eye-slash" aria-hidden="true"></i> Inactive</label>
                        </div>
                    </div>
                </div>
                <div class="box-footer">
                    <a href="{{ URL::to('delivery-zone') }}" class="gt-btn gt-btn--soft">Cancel</a>
                    <button type="submit" class="gt-btn gt-btn--brand"><i class="fa fa-check" aria-hidden="true"></i> Save zone</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection