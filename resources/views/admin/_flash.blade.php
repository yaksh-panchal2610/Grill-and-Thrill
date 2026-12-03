<?php if (Session::get('success_message') != "") { ?>
    <div class="alert {{ Session::get('alert-class', 'alert-info') }}" style="margin: 16px 16px 0;">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        {{ Session::get('success_message') }}
    </div>
<?php } ?>
@if($errors->any())
    <div class="alert alert-danger" style="margin: 16px 16px 0;">
        <ul style="margin:0;padding-left:18px;">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif