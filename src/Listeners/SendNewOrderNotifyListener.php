<?php

namespace GIS\ProductVariation\Listeners;

use GIS\ProductVariation\Events\CreateNewOrderEvent;
use GIS\ProductVariation\Notifications\NewOrderClientNotification;
use GIS\ProductVariation\Notifications\NewOrderCustomerNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendNewOrderNotifyListener implements ShouldQueue
{
    public function __construct() {}

    public function handle(CreateNewOrderEvent $event): void
    {
        $order = $event->order;

        if (
            config("product-variation.enableClientNotify") &&
            ! empty(config("product-variation.clientNotifyEmails"))
        ) { $order->notify(new NewOrderClientNotification()); }

        if (
            config("product-variation.enableCustomerNotify") &&
            $order->customer &&
            ! empty($order->customer->email)
        ) { $order->notify(new NewOrderCustomerNotification()); }
    }
}
