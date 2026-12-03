<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class DeliveryZoneController extends Controller
{
    public function index()
    {
        return view('admin/delivery-zones/index', [
            'pageName' => 'delivery_zones',
            'orderCount' => $this->orderCount,
            'zones' => DeliveryZone::orderBy('postcode_prefix')->get(),
        ]);
    }

    public function create()
    {
        return view('admin/delivery-zones/form', [
            'pageName' => 'delivery_zones',
            'orderCount' => $this->orderCount,
            'zone' => new DeliveryZone(['status' => 'active', 'delivery_charge' => 3, 'min_order' => 15]),
        ]);
    }

    public function store(Request $request)
    {
        DeliveryZone::create($this->validated($request));
        $this->flash('Delivery zone added.');

        return redirect('delivery-zone');
    }

    public function show($id)
    {
        return redirect('delivery-zone/' . $id . '/edit');
    }

    public function edit($id)
    {
        return view('admin/delivery-zones/form', [
            'pageName' => 'delivery_zones',
            'orderCount' => $this->orderCount,
            'zone' => DeliveryZone::findOrFail($id),
        ]);
    }

    public function update(Request $request, $id)
    {
        DeliveryZone::findOrFail($id)->update($this->validated($request, $id));
        $this->flash('Delivery zone updated.');

        return redirect('delivery-zone');
    }

    public function destroy($id)
    {
        DeliveryZone::findOrFail($id)->delete();
        $this->flash('Delivery zone deleted.');

        return redirect('delivery-zone');
    }

    protected function validated(Request $request, $id = null)
    {
        $request->merge(['postcode_prefix' => strtoupper(preg_replace('/\s+/', '', (string) $request->postcode_prefix))]);

        $data = $request->validate([
            'postcode_prefix' => ['required', 'max:4', 'regex:/^[A-Z]{1,2}([0-9][A-Z0-9]?)?$/', 'unique:delivery_zones,postcode_prefix' . ($id ? ',' . $id : '')],
            'delivery_charge' => 'required|numeric|min:0|max:99',
            'min_order' => 'required|numeric|min:0|max:999',
            'free_over' => 'nullable|numeric|min:0|max:999',
            'status' => 'required|in:active,inactive',
        ], [
            'postcode_prefix.regex' => 'Use the first part of a postcode, like IG2 or E12 (or just IG for the whole area).',
        ]);

        $data['free_over'] = $request->filled('free_over') ? $request->free_over : null;

        return $data;
    }

    protected function flash($message)
    {
        Session::flash('success_message', $message);
        Session::flash('alert-class', 'alert-success');
    }
}