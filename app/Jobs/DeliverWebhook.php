<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use App\Services\Webhooks;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DeliverWebhook implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $deliveryId) {}

    public function handle(): void
    {
        if ($delivery = WebhookDelivery::with('webhook')->find($this->deliveryId)) {
            Webhooks::deliver($delivery);
        }
    }
}
