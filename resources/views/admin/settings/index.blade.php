@extends('layouts.admin.main')
@section('content')

<section class="content-header">
    <h1>Shop settings <small>Opening hours &amp; notifications</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ URL::to('dashboard') }}"><i class="fa fa-th-large"></i> Dashboard</a></li>
        <li class="active">Shop settings</li>
    </ol>
</section>

<section class="content">
    <div class="gt-form-grid">
        <div class="box gt-form-card">
            <div class="box-header with-border">
                <h3 class="box-title">Opening hours</h3>
            </div>

            @include('admin._flash')

            <form method="post" action="{{ URL::to('settings') }}">
                @csrf
                <div class="box-body">

                    <div class="alert {{ $isOpenNow ? 'alert-success' : 'alert-danger' }}" style="margin-bottom:18px;">
                        <strong>{{ $isOpenNow ? 'Open now' : 'Closed now' }}</strong> · UK time {{ $ukTime }}.
                        {{ $isOpenNow ? 'Customers can order.' : 'Customers cannot add to cart or pay.' }}
                    </div>

                    <div class="form-group">
                        <label style="display:flex;gap:10px;align-items:center;cursor:pointer;">
                            <input type="checkbox" name="shop_open" value="1" @if($settings['shop_open'] == '1') checked @endif>
                            Accept online orders (turn off to close the shop instantly, e.g. holidays)
                        </label>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="open_time">Opens at (UK time)</label>
                                <input type="time" class="form-control" id="open_time" name="open_time" value="{{ old('open_time', $settings['open_time']) }}" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="close_time">Closes at (UK time)</label>
                                <input type="time" class="form-control" id="close_time" name="close_time" value="{{ old('close_time', $settings['close_time']) }}" required>
                                <p class="help-block">Closing after midnight is fine (e.g. 12:00 → 01:00).</p>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="closed_message">Message shown when closed</label>
                        <input type="text" class="form-control" id="closed_message" name="closed_message" maxlength="255" value="{{ old('closed_message', $settings['closed_message']) }}">
                    </div>

                    <div class="form-group">
                        <label for="admin_email">Email for new order alerts</label>
                        <input type="email" class="form-control" id="admin_email" name="admin_email" placeholder="orders@yourshop.co.uk" value="{{ old('admin_email', $settings['admin_email']) }}">
                        <p class="help-block">Needs MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD set in the server environment.</p>
                    </div>
                </div>

                <div class="box-footer">
                    <button type="submit" class="gt-btn gt-btn--brand"><i class="fa fa-check" aria-hidden="true"></i> Save settings</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection