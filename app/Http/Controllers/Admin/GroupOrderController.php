<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GroupOrder;
use App\Models\Order;

class GroupOrderController extends Controller
{
    public function index()
    {
        $groups = GroupOrder::with('host', 'items')->orderByDesc('id')->limit(100)->get();
        $orders = Order::paid()->whereIn('group_order_id', $groups->pluck('id'))->get()->keyBy('group_order_id');

        return view('admin/group-orders/index', [
            'pageName' => 'group_orders',
            'orderCount' => $this->orderCount,
            'groups' => $groups,
            'orders' => $orders,
        ]);
    }
}