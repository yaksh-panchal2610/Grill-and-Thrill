<?php

namespace App\Services;

use App\Models\DeliveryZone;
use App\Models\PromoCode;

/**
 * One place that works out the money for an order.
 * Used by the checkout page, the live AJAX quotes and the payment step,
 * so the customer always pays what they were shown.
 */
class OrderPricing
{
    public static function quote($cartItems, $method = 'Pickup', $postCode = null, $promoCode = null)
    {
        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += $item->quantity * $item->price;
        }
        $subtotal = round($subtotal, 2);

        $result = [
            'subtotal' => $subtotal,
            'discount' => 0,
            'delivery_charge' => 0,
            'total' => $subtotal,
            'promo' => null,
            'promo_error' => null,
            'zone' => null,
            'delivery_error' => null,
            'post_code' => null,
        ];

        // Promo code
        if ($promoCode) {
            $promo = PromoCode::findByCode($promoCode);
            if (!$promo) {
                $result['promo_error'] = 'This promo code does not exist.';
            } elseif ($problem = $promo->problemFor($subtotal)) {
                $result['promo_error'] = $problem;
            } else {
                $result['promo'] = $promo;
                $result['discount'] = $promo->discountFor($subtotal);
            }
        }

        // Delivery
        if ($method == 'Delivery') {
            if (!DeliveryZone::deliveryAvailable()) {
                $result['delivery_error'] = 'Delivery is not available right now. Please choose pickup.';
            } elseif (!DeliveryZone::isValidPostcode($postCode)) {
                $result['delivery_error'] = 'Please enter a valid UK postcode.';
            } else {
                $result['post_code'] = static::formatPostcode($postCode);
                $zone = DeliveryZone::findForPostcode($postCode);
                if (!$zone) {
                    $result['delivery_error'] = 'Sorry, we do not deliver to ' . $result['post_code'] . ' yet. Pickup is available.';
                } elseif ($subtotal < $zone->min_order) {
                    $result['zone'] = $zone;
                    $result['delivery_error'] = 'Minimum order for delivery to ' . strtoupper($zone->postcode_prefix) . ' is £' . number_format($zone->min_order, 2) . '.';
                } else {
                    $result['zone'] = $zone;
                    $free = $zone->free_over !== null && $subtotal >= $zone->free_over;
                    $result['delivery_charge'] = $free ? 0 : round($zone->delivery_charge, 2);
                }
            }
        }

        $result['total'] = round($subtotal - $result['discount'] + $result['delivery_charge'], 2);

        return $result;
    }

    /** "ig26jx" -> "IG2 6JX" */
    public static function formatPostcode($postCode)
    {
        $pc = DeliveryZone::normalise($postCode);

        return strlen($pc) > 3 ? substr($pc, 0, -3) . ' ' . substr($pc, -3) : $pc;
    }

    /** Small array for JSON responses. */
    public static function toJson(array $quote)
    {
        return [
            'subtotal' => number_format($quote['subtotal'], 2, '.', ''),
            'discount' => number_format($quote['discount'], 2, '.', ''),
            'delivery_charge' => number_format($quote['delivery_charge'], 2, '.', ''),
            'total' => number_format($quote['total'], 2, '.', ''),
            'promo_code' => $quote['promo'] ? $quote['promo']->code : null,
            'promo_label' => $quote['promo'] ? $quote['promo']->label() : null,
            'promo_error' => $quote['promo_error'],
            'delivery_error' => $quote['delivery_error'],
        ];
    }
}