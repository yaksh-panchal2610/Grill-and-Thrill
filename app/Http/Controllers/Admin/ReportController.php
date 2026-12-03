<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDetails;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        $orders = $this->ordersQuery($from, $to)->get();
        $revenue = $orders->sum(function ($o) {
            return $o->grandTotal();
        });

        // Sales per day for the table
        $daily = $orders->groupBy(function ($o) {
            return Carbon::parse($o->created_at)->timezone('Europe/London')->format('Y-m-d');
        })->map(function ($dayOrders) {
            return [
                'orders' => $dayOrders->count(),
                'revenue' => $dayOrders->sum(function ($o) {
                    return $o->grandTotal();
                }),
            ];
        })->sortKeysDesc();

        $topProducts = OrderDetails::selectRaw('product_id, SUM(quantity) as qty, SUM(quantity * price) as sales')
            ->whereIn('order_id', $orders->pluck('id'))
            ->groupBy('product_id')
            ->orderByDesc('qty')
            ->with('product')
            ->limit(10)
            ->get();

        return view('admin/reports/index', [
            'pageName' => 'reports',
            'orderCount' => $this->orderCount,
            'from' => $from,
            'to' => $to,
            'summary' => [
                'orders' => $orders->count(),
                'revenue' => $revenue,
                'average' => $orders->count() ? $revenue / $orders->count() : 0,
                'discounts' => $orders->sum('discount'),
                'delivery' => $orders->where('delivery_method', 'Delivery')->count(),
                'pickup' => $orders->where('delivery_method', '!=', 'Delivery')->count(),
            ],
            'daily' => $daily,
            'topProducts' => $topProducts,
        ]);
    }

    /** Download the orders in the chosen dates as a CSV file (opens in Excel / Google Sheets). */
    public function export(Request $request)
    {
        [$from, $to] = $this->range($request);
        $orders = $this->ordersQuery($from, $to)->with('customer', 'order_details.product')->get();

        $filename = 'grill-and-thrill-orders-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order', 'Date', 'Time', 'Customer', 'Phone', 'Email', 'Method', 'Post code', 'Status', 'Items', 'Subtotal', 'Discount', 'Promo', 'Delivery', 'Total']);

            foreach ($orders as $o) {
                $created = Carbon::parse($o->created_at)->timezone('Europe/London');
                $items = $o->order_details->map(function ($d) {
                    return $d->quantity . 'x ' . ($d->product->name ?? 'Item') . ($d->variation ? ' (' . $d->variation . ')' : '');
                })->implode('; ');

                fputcsv($out, [
                    $o->id,
                    $created->format('Y-m-d'),
                    $created->format('H:i'),
                    trim(($o->customer->first_name ?? '') . ' ' . ($o->customer->last_name ?? '')),
                    $o->customer->contact_no ?? '',
                    $o->customer->email ?? '',
                    $o->delivery_method,
                    $o->post_code,
                    $o->status,
                    $items,
                    number_format($o->total_price, 2, '.', ''),
                    number_format($o->discount, 2, '.', ''),
                    $o->promo_code,
                    number_format($o->delivery_charge, 2, '.', ''),
                    number_format($o->grandTotal(), 2, '.', ''),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    protected function range(Request $request)
    {
        $tz = 'Europe/London';
        try {
            $from = $request->filled('from') ? Carbon::parse($request->from, $tz)->startOfDay() : Carbon::now($tz)->subDays(6)->startOfDay();
            $to = $request->filled('to') ? Carbon::parse($request->to, $tz)->endOfDay() : Carbon::now($tz)->endOfDay();
        } catch (\Throwable $e) {
            $from = Carbon::now($tz)->subDays(6)->startOfDay();
            $to = Carbon::now($tz)->endOfDay();
        }

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    /** Paid orders, not cancelled, inside the dates (dates are UK time, stored as UTC). */
    protected function ordersQuery($from, $to)
    {
        return Order::paid()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$from->copy()->timezone('UTC'), $to->copy()->timezone('UTC')])
            ->orderByDesc('id');
    }
}