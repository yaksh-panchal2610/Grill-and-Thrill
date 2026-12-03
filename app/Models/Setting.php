<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** Loaded once per request. */
    protected static $cache = null;

    public static function get($key, $default = null)
    {
        if (static::$cache === null) {
            try {
                static::$cache = static::pluck('value', 'key')->toArray();
            } catch (\Throwable $e) {
                static::$cache = [];
            }
        }

        return array_key_exists($key, static::$cache) && static::$cache[$key] !== null
            ? static::$cache[$key]
            : $default;
    }

    public static function put($key, $value)
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        static::$cache = null;
    }

    /** Shop timezone (UK). */
    public static function now()
    {
        return Carbon::now('Europe/London');
    }

    /**
     * Shop is open when the manual switch is ON and the UK time is inside opening hours.
     * Closing time after midnight (e.g. 12:00 → 02:00) is supported.
     */
    public static function isShopOpen()
    {
        if (static::get('shop_open', '1') != '1') {
            return false;
        }

        $open = static::get('open_time', '00:00');
        $close = static::get('close_time', '23:59');
        $now = static::now()->format('H:i');

        if ($open == $close) {
            return true; // open all day
        }
        if ($open < $close) {
            return $now >= $open && $now < $close;
        }

        return $now >= $open || $now < $close;
    }

    public static function closedMessage()
    {
        return static::get('closed_message', 'We are closed right now.');
    }

    public static function openingHoursText()
    {
        $open = Carbon::createFromFormat('H:i', static::get('open_time', '12:00'));
        $close = Carbon::createFromFormat('H:i', static::get('close_time', '23:00'));

        return $open->format('g:i A') . ' – ' . $close->format('g:i A');
    }
}