<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $fillable = ['code', 'type', 'value', 'min_order', 'max_uses', 'used_count', 'expires_at', 'status'];

    protected $casts = [
        'expires_at' => 'date',
    ];

    public static function findByCode($code)
    {
        return static::where('code', strtoupper(trim((string) $code)))->first();
    }

    /** Returns an error message, or null when the code can be used. */
    public function problemFor($subtotal)
    {
        if ($this->status != 'active') {
            return 'This promo code is not active.';
        }
        if ($this->expires_at && $this->expires_at->endOfDay()->isPast()) {
            return 'This promo code has expired.';
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return 'This promo code has been fully used.';
        }
        if ($subtotal < $this->min_order) {
            return 'Spend £' . number_format($this->min_order, 2) . ' or more to use this code.';
        }

        return null;
    }

    public function discountFor($subtotal)
    {
        $discount = $this->type == 'percent'
            ? $subtotal * ($this->value / 100)
            : $this->value;

        return round(min($discount, $subtotal), 2);
    }

    public function label()
    {
        return $this->type == 'percent'
            ? rtrim(rtrim(number_format($this->value, 2), '0'), '.') . '% off'
            : '£' . number_format($this->value, 2) . ' off';
    }
}