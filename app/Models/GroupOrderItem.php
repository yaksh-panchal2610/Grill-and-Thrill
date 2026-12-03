<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroupOrderItem extends Model
{
    protected $fillable = [
        'group_order_id', 'member_name', 'member_token', 'product_id', 'variation',
        'flavour', 'side', 'sauce', 'drink', 'removable', 'price', 'quantity',
    ];

    public function product()
    {
        return $this->hasOne(Product::class, 'id', 'product_id');
    }

    public function options()
    {
        return array_values(array_filter([
            $this->variation, $this->flavour, $this->side, $this->sauce, $this->drink,
            $this->removable ? 'No ' . $this->removable : null,
        ]));
    }
}