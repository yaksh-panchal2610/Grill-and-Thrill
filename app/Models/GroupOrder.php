<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class GroupOrder extends Model
{
    protected $fillable = ['code', 'customer_id', 'title', 'status', 'expires_at'];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public static function newCode()
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function items()
    {
        return $this->hasMany(GroupOrderItem::class, 'group_order_id', 'id')->orderBy('id');
    }

    public function host()
    {
        return $this->hasOne(Customer::class, 'id', 'customer_id');
    }

    public function isOpen()
    {
        return $this->status == 'open' && (!$this->expires_at || $this->expires_at->isFuture());
    }

    public function total()
    {
        return $this->items->sum(function ($item) {
            return $item->price * $item->quantity;
        });
    }
}