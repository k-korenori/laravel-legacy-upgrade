<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderCompleted extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $items;
    public $user;

    public function __construct($order, $items, $user)
    {
        $this->order = $order;
        $this->items = $items;
        $this->user = $user;
    }

    public function build()
    {
        return $this->subject('【ひびストア】ご注文ありがとうございます（注文番号：' . $this->order->order_no . '）')
            ->text('emails.order_completed');
    }
}
