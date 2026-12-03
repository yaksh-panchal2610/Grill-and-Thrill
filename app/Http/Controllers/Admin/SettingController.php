<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class SettingController extends Controller
{
    public function index()
    {
        return view('admin/settings/index', [
            'pageName' => 'settings',
            'orderCount' => $this->orderCount,
            'settings' => [
                'shop_open' => Setting::get('shop_open', '1'),
                'open_time' => Setting::get('open_time', '12:00'),
                'close_time' => Setting::get('close_time', '23:00'),
                'closed_message' => Setting::get('closed_message', ''),
                'admin_email' => Setting::get('admin_email', ''),
            ],
            'isOpenNow' => Setting::isShopOpen(),
            'ukTime' => Setting::now()->format('H:i'),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'open_time' => 'required|date_format:H:i',
            'close_time' => 'required|date_format:H:i',
            'closed_message' => 'nullable|max:255',
            'admin_email' => 'nullable|email',
        ]);

        Setting::put('shop_open', $request->has('shop_open') ? '1' : '0');
        Setting::put('open_time', $request->open_time);
        Setting::put('close_time', $request->close_time);
        Setting::put('closed_message', $request->closed_message);
        Setting::put('admin_email', $request->admin_email);

        Session::flash('success_message', 'Shop settings saved.');
        Session::flash('alert-class', 'alert-success');

        return redirect('settings');
    }

    /** One-click open/close from the dashboard. */
    public function toggleShop()
    {
        $open = Setting::get('shop_open', '1') == '1';
        Setting::put('shop_open', $open ? '0' : '1');

        Session::flash('success_message', $open ? 'Shop closed. Customers cannot order now.' : 'Shop is open for orders.');
        Session::flash('alert-class', $open ? 'alert-danger' : 'alert-success');

        return redirect()->back();
    }
}