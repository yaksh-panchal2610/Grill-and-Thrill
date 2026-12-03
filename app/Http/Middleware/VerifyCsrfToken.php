<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
        protected $except = [
        'webhook', // Stripe posts here without a CSRF token (it is checked with the Stripe signature instead)
    ];
}
