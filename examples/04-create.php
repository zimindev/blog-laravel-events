<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use App\Mail\Receipt;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

final class SendReceipt implements ShouldQueue
{
    public function handle(OrderPaid $event): void
    {
        Mail::to($event->order->email)->send(new Receipt($event->order));
    }
}
