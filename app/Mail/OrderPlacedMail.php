<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderPlacedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $forAdmin;

    public function __construct(Order $order, $forAdmin = false)
    {
        $this->order = $order;
        $this->forAdmin = $forAdmin;
    }

    public function build()
    {
        $subject = $this->forAdmin
            ? 'New order #' . $this->order->id . ' – £' . number_format($this->order->grandTotal(), 2)
            : 'Order #' . $this->order->id . ' confirmed – Grill and Thrill';

        return $this->subject($subject)->view('emails.order-placed');
    }
}