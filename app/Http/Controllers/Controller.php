<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;
    public $orderCount = [];
    
       public function __construct()
    {
        // One query instead of five. Unpaid (abandoned) checkouts are not counted.
        $counts = Order::paid()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        foreach (['new', 'preparing', 'sent_to_delivery', 'completed', 'cancelled'] as $status) {
            $this->orderCount[$status] = (int) ($counts[$status] ?? 0);
        }
    }
}
