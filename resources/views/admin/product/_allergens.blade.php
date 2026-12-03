@php $gtChosen = isset($productData) ? $productData->allergenList() : []; @endphp
<div class="form-group gt-allergens">
    <label style="display:block;">Allergens <small style="font-weight:400;color:#78716C;">(UK law: tick every allergen this dish contains)</small></label>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:6px 14px;margin-top:6px;">
        @foreach(\App\Models\Product::ALLERGENS as $allergen)
        <label style="font-weight:500;display:flex;gap:8px;align-items:center;cursor:pointer;margin:0;">
            <input type="checkbox" name="allergens[]" value="{{ $allergen }}" @if(in_array($allergen, $gtChosen)) checked @endif>
            {{ $allergen }}
        </label>
        @endforeach
    </div>
</div>