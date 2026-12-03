<?php

namespace App\Services;

use App\Models\GroupOrder;
use App\Models\Order;
use App\Models\PromoCode;
use Illuminate\Support\Facades\DB;

class OrderPayment
{
    /**
     * Mark an order as paid exactly once (the success page and the Stripe webhook
     * can both arrive; only the first one does the work).
     */
    public static function markPaid(Order $order)
    {
        $changed = DB::transaction(function () use ($order) {
            $fresh = Order::where('id', $order->id)->lockForUpdate()->first();
            if (!$fresh || $fresh->payment_status === 'paid') {
                return false;
            }

            $fresh->payment_status = 'paid';
            $fresh->status = 'new';
            $fresh->paid_at = now();
            $fresh->save();

            if ($fresh->promo_code) {
                PromoCode::where('code', $fresh->promo_code)->increment('used_count');
            }

            if ($fresh->group_order_id) {
                GroupOrder::where('id', $fresh->group_order_id)->update(['status' => 'ordered']);
            }

            return true;
        });

        if ($changed) {
            OrderNotifier::orderPlaced($order->fresh());
        }

        return $changed;
    }
}