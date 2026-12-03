<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    public function customer()
    {
        return $this->hasOne(Customer::class, 'id', 'customer_id');
    }

    public function order_details()
    {
        return $this->hasMany(OrderDetails::class, 'order_id', 'id');
    }

    public function group_order()
    {
        return $this->hasOne(GroupOrder::class, 'id', 'group_order_id');
    }

    /** Only orders that were actually paid should reach the kitchen. */
    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function grandTotal()
    {
        return round($this->total_price + $this->delivery_charge - $this->discount, 2);
    }

    public static function statusLabels()
    {
        return [
            'new' => 'Order received',
            'preparing' => 'Preparing your food',
            'sent_to_delivery' => 'Out for delivery / ready',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
    }

    public function statusLabel()
    {
        return static::statusLabels()[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }
}