<?php

namespace App\Services;

use Cart;

class CartHelper
{
    /** Next free cart line id (the old count()-based id could clash after a removal). */
    public static function nextId()
    {
        $ids = Cart::getContent()->keys()->map(function ($id) {
            return (int) $id;
        });

        return $ids->isEmpty() ? 0 : $ids->max() + 1;
    }
}