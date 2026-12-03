<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;

class PromoCodeController extends Controller
{
    public function index()
    {
        return view('admin/promo-codes/index', [
            'pageName' => 'promo_codes',
            'orderCount' => $this->orderCount,
            'promos' => PromoCode::orderByDesc('id')->get(),
        ]);
    }

    public function create()
    {
        return view('admin/promo-codes/form', [
            'pageName' => 'promo_codes',
            'orderCount' => $this->orderCount,
            'promo' => new PromoCode(['type' => 'percent', 'status' => 'active', 'min_order' => 0]),
        ]);
    }

    public function store(Request $request)
    {
        PromoCode::create($this->validated($request));
        $this->flash('Promo code created.');

        return redirect('promo-code');
    }

    public function show($id)
    {
        return redirect('promo-code/' . $id . '/edit');
    }

    public function edit($id)
    {
        return view('admin/promo-codes/form', [
            'pageName' => 'promo_codes',
            'orderCount' => $this->orderCount,
            'promo' => PromoCode::findOrFail($id),
        ]);
    }

    public function update(Request $request, $id)
    {
        PromoCode::findOrFail($id)->update($this->validated($request, $id));
        $this->flash('Promo code updated.');

        return redirect('promo-code');
    }

    public function destroy($id)
    {
        PromoCode::findOrFail($id)->delete();
        $this->flash('Promo code deleted.');

        return redirect('promo-code');
    }

    protected function validated(Request $request, $id = null)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->code))]);

        $data = $request->validate([
            'code' => ['required', 'max:40', 'regex:/^[A-Z0-9_-]+$/', 'unique:promo_codes,code' . ($id ? ',' . $id : '')],
            'type' => 'required|in:percent,fixed',
            'value' => 'required|numeric|min:0.01|max:999',
            'min_order' => 'nullable|numeric|min:0|max:999',
            'max_uses' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date',
            'status' => 'required|in:active,inactive',
        ], [
            'code.regex' => 'Use only letters, numbers, - or _ (for example WELCOME10).',
        ]);

        if ($data['type'] == 'percent' && $data['value'] > 100) {
            throw ValidationException::withMessages(['value' => 'A percent discount cannot be more than 100.']);
        }

        $data['min_order'] = $request->filled('min_order') ? $request->min_order : 0;
        $data['max_uses'] = $request->filled('max_uses') ? $request->max_uses : null;
        $data['expires_at'] = $request->filled('expires_at') ? $request->expires_at : null;

        return $data;
    }

    protected function flash($message)
    {
        Session::flash('success_message', $message);
        Session::flash('alert-class', 'alert-success');
    }
}