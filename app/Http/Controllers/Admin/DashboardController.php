<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\Product;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $tz = 'Europe/London';
        $todayStart = Carbon::now($tz)->startOfDay()->timezone('UTC');
        $weekStart = Carbon::now($tz)->subDays(6)->startOfDay()->timezone('UTC');

        $sales = function ($from) {
            $orders = Order::paid()->where('status', '!=', 'cancelled')->where('created_at', '>=', $from)->get();

            return [
                'orders' => $orders->count(),
                'revenue' => $orders->sum(function ($o) {
                    return $o->grandTotal();
                }),
            ];
        };

        $today = $sales($todayStart);
        $week = $sales($weekStart);

        $weekOrderIds = Order::paid()->where('status', '!=', 'cancelled')->where('created_at', '>=', $weekStart)->pluck('id');
        $topProducts = OrderDetails::selectRaw('product_id, SUM(quantity) as qty')
            ->whereIn('order_id', $weekOrderIds)
            ->groupBy('product_id')
            ->orderByDesc('qty')
            ->with('product')
            ->limit(5)
            ->get();

        $cardData = [
            'total_categories' => Category::count(),
            'total_products' => Product::count(),
            'sold_out' => Product::where('in_stock', false)->count(),
            'today_orders' => $today['orders'],
            'today_revenue' => $today['revenue'],
            'week_orders' => $week['orders'],
            'week_revenue' => $week['revenue'],
            'week_average' => $week['orders'] ? $week['revenue'] / $week['orders'] : 0,
        ];

        return view('admin/dashboard', [
            'pageName' => 'dashboard',
            'cardData' => $cardData,
            'topProducts' => $topProducts,
            'orderCount' => $this->orderCount,
            'shopOpen' => Setting::isShopOpen(),
            'shopSwitchOn' => Setting::get('shop_open', '1') == '1',
            'openingHours' => Setting::openingHoursText(),
        ]);
    }

    public function create()
    {
    }

    public function store(Request $request)
    {
    }

    public function show($id)
    {
    }

    public function edit($id)
    {
    }

    public function update(Request $request, $id)
    {
    }

    public function destroy($id)
    {
    }
}