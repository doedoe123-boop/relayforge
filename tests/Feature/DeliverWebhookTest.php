<?php

use App\Jobs\DeliverWebhook;
use App\Models\Delivery;
use App\Models\Endpoint;
use App\Models\Event;
use Illuminate\Support\Facades\Http;

it('signs and delivers a webhook payload', function (): void {
    Http::fake([
        'consumer.test/*' => Http::response(['received' => true]),
    ]);

    $endpoint = Endpoint::query()->create([
        'name' => 'Consumer',
        'url' => 'https://consumer.test/webhooks',
        'secret' => 'signing-secret',
        'events' => ['*'],
        'is_active' => true,
    ]);

    $event = Event::query()->create([
        'name' => 'invoice.created',
        'payload' => ['invoice_id' => 1001],
    ]);

    $delivery = Delivery::query()->create([
        'event_id' => $event->id,
        'endpoint_id' => $endpoint->id,
        'status' => Delivery::STATUS_PENDING,
    ]);

    (new DeliverWebhook($delivery->id))->handle();

    expect($delivery->fresh())
        ->status->toBe(Delivery::STATUS_DELIVERED)
        ->attempts->toBe(1)
        ->response_status->toBe(200);

    Http::assertSent(fn ($request): bool =>
        $request->hasHeader('X-RelayForge-Signature')
        && $request->hasHeader('X-RelayForge-Delivery', $delivery->id)
    );
});
