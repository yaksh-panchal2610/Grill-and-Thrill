<?php

namespace App\Services;

use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends order emails. A mail problem must never break checkout,
 * so every send is wrapped and only logged on failure.
 */
class OrderNotifier
{
    public static function orderPlaced(Order $order)
    {
        $order->loadMissing('customer', 'order_details.product');

        if ($order->customer && $order->customer->email) {
            static::send($order->customer->email, new OrderPlacedMail($order));
        }

        $adminEmail = Setting::get('admin_email') ?: env('ADMIN_EMAIL');
        if ($adminEmail) {
            static::send($adminEmail, new OrderPlacedMail($order, true));
        }
    }

    public static function statusChanged(Order $order)
    {
        $order->loadMissing('customer');

        if ($order->customer && $order->customer->email) {
            static::send($order->customer->email, new OrderStatusMail($order));
        }
    }

    protected static function send($to, $mailable)
    {
        // No mail server configured yet (e.g. local XAMPP): skip quietly.
        if (!env('MAIL_HOST') || env('MAIL_HOST') == 'mailhog') {
            return;
        }

        try {
            Mail::to($to)->send($mailable);
        } catch (\Throwable $e) {
            Log::warning('Order email failed: ' . $e->getMessage());
        }
    }
}