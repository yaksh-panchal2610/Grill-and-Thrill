<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    protected $fillable = ['postcode_prefix', 'delivery_charge', 'min_order', 'free_over', 'status'];

    /** "ig2 6jx" -> "IG26JX" */
    public static function normalise($postCode)
    {
        return strtoupper(preg_replace('/\s+/', '', (string) $postCode));
    }

    /** Basic UK postcode format check. */
    public static function isValidPostcode($postCode)
    {
        return (bool) preg_match('/^[A-Z]{1,2}[0-9][A-Z0-9]?[0-9][A-Z]{2}$/', static::normalise($postCode));
    }

    /**
     * Find the zone for a postcode. A zone prefix can be a full outward code ("IG2")
     * or just the area letters ("IG"). The full outward code wins.
     */
    public static function findForPostcode($postCode)
    {
        $pc = static::normalise($postCode);
        if (!static::isValidPostcode($pc)) {
            return null;
        }

        $outward = substr($pc, 0, -3);
        preg_match('/^[A-Z]+/', $outward, $m);
        $area = $m[0] ?? '';

        $zones = static::where('status', 'active')->get();

        $exact = $zones->first(function ($z) use ($outward) {
            return strtoupper(trim($z->postcode_prefix)) === $outward;
        });

        return $exact ?: $zones->first(function ($z) use ($area) {
            return strtoupper(trim($z->postcode_prefix)) === $area;
        });
    }

    public static function deliveryAvailable()
    {
        return static::where('status', 'active')->exists();
    }
}