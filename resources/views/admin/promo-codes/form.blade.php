@extends('layouts.admin.main')
@section('content')

<section class="content-header">
    <h1>Promo code <small>{{ $promo->exists ? 'Edit' : 'Create' }}</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ URL::to('dashboard') }}"><i class="fa fa-th-large"></i> Dashboard</a></li>
        <li><a href="{{ URL::to('promo-code') }}">Promo codes</a></li>
        <li class="active">{{ $promo->exists ? 'Edit' : 'Create' }}</li>
    </ol>
</section>

<section class="content">
    <div class="gt-form-grid">
        <div class="box gt-form-card">
            <div class="box-header with-border">
                <h3 class="box-title">{{ $promo->exists ? 'Edit '.$promo->code : 'New promo code' }}</h3>
            </div>

            @include('admin._flash')

            <form method="post" action="{{ $promo->exists ? URL::to('promo-code/'.$promo->id) : URL::to('promo-code') }}">
                @csrf
                @if($promo->exists) @method('PUT') @endif
                <div class="box-body">
                    <div class="form-group">
                        <label for="code">Code</label>
                        <input type="text" class="form-control" id="code" name="code" maxlength="40" placeholder="WELCOME10" style="text-transform:uppercase;" value="{{ old('code', $promo->code) }}" required>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="type">Type</label>
                                <select class="form-control" id="type" name="type">
                                    <option value="percent" @if(old('type', $promo->type) == 'percent') selected @endif>Percent off (%)</option>
                                    <option value="fixed" @if(old('type', $promo->type) == 'fixed') selected @endif>Fixed amount off (£)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="value">Value</label>
                                <input type="number" step="0.01" min="0.01" class="form-control" id="value" name="value" placeholder="10" value="{{ old('value', $promo->value) }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="min_order">Minimum order (£)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="min_order" name="min_order" value="{{ old('min_order', $promo->min_order) }}">
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="max_uses">Max uses</label>
                                <input type="number" min="1" class="form-control" id="max_uses" name="max_uses" placeholder="Unlimited" value="{{ old('max_uses', $promo->max_uses) }}">
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="expires_at">Expires on</label>
                                <input type="date" class="form-control" id="expires_at" name="expires_at" value="{{ old('expires_at', $promo->expires_at ? $promo->expires_at->format('Y-m-d') : '') }}">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label style="display:block;">Status</label>
                        <div class="gt-switch" role="radiogroup" aria-label="Status">
                            <label><input type="radio" name="status" value="active" @if(old('status', $promo->status) == 'active') checked @endif> <i class="fa fa-check-circle" aria-hidden="true"></i> Active</label>
                            <label><input type="radio" name="status" value="inactive" @if(old('status', $promo->status) == 'inactive') checked @endif> <i class="fa fa-eye-slash" aria-hidden="true"></i> Inactive</label>
                        </div>
                    </div>
                </div>
                <div class="box-footer">
                    <a href="{{ URL::to('promo-code') }}" class="gt-btn gt-btn--soft">Cancel</a>
                    <button type="submit" class="gt-btn gt-btn--brand"><i class="fa fa-check" aria-hidden="true"></i> Save code</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection