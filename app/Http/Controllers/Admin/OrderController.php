<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class OrderController extends Controller
{
    public function index()
    {
    }

    public function create()
    {
    }

    public function store(Request $request)
    {
    }

    public function show($id)
    {
        $orderData = Order::with('order_details.product', 'customer')->findOrFail($id);
        $pageName = 'order_details';

        return view('admin/order/details', ['pageName' => $pageName, 'orderData' => $orderData, 'orderCount' => $this->orderCount]);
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

    public function orderList($status)
    {
        $allOrders = Order::paid()->where('status', $status)->with('order_details', 'customer', 'order_details.product')->orderByDesc('id')->get();
        $pageName = $status . '_order';

        return view('admin/order/list', ['pageName' => $pageName, 'allOrders' => $allOrders, 'orderCount' => $this->orderCount]);
    }

    public function updateOrderStatus($id, $status)
    {
        $orderData = Order::findOrFail($id);
        if (!in_array($status, ['preparing', 'sent_to_delivery', 'completed', 'cancelled'])) {
            return response()->json(['error' => 'Unknown status'], 422);
        }
        $orderStatusToBe = $orderCurrentStatus = 0;
        if ($status == 'preparing') {
            $orderStatusToBe = 1;
        } else if ($status == 'sent_to_delivery') {
            $orderStatusToBe = 2;
        } else if ($status == 'completed') {
            $orderStatusToBe = 3;
        } else if ($status == 'cancelled') {
            $orderStatusToBe = 4;
        }
        if ($orderData->status == 'preparing') {
            $orderCurrentStatus = 1;
        } else if ($orderData->status == 'sent_to_delivery') {
            $orderCurrentStatus = 2;
        } else if ($orderData->status == 'completed') {
            $orderCurrentStatus = 3;
        } else if ($orderData->status == 'cancelled') {
            $orderCurrentStatus = 4;
        }

        if ($orderCurrentStatus >= $orderStatusToBe) {
            Session::flash('success_message', 'Order already updated.');
            Session::flash('alert-class', 'alert-danger');

            return response()->json(['success' => 'success'], 200);
        }

        $orderData->status = $status;
        $orderData->save();

        // Let the customer know (email is skipped quietly if mail is not set up).
        OrderNotifier::statusChanged($orderData);

        Session::flash('success_message', 'Order status updated successfully.');
        Session::flash('alert-class', 'alert-success');

        return response()->json(['success' => 'success'], 200);
    }

    public function checkNewOrder()
    {
        $newOrderCount = Order::where('status', 'new')->where('payment_status', 'paid')->count();

        return response()->json(['success' => 'success', 'newOrderCount' => $newOrderCount], 200);
    }

    /** 80mm kitchen ticket, grouped by person for group orders. Opens the print dialog. */
    public function kitchenTicket($id)
    {
        $orderData = Order::with('order_details.product', 'customer')->findOrFail($id);

        return view('admin/order/ticket', ['orderData' => $orderData]);
    }
}