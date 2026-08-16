<?php

use App\Jobs\DeliverWebhook;
use App\Models\Endpoint;
use Illuminate\Support\Facades\Queue;

it('stores an event and queues matching deliveries', function (): void {
    Queue::fake();

    Endpoint::query()->create([
        'name' => 'Billing consumer',
        'url' => 'https://consumer.test/webhooks',
        'secret' => 'test-secret',
        'events' => ['invoice.created'],
        'is_active' => true,
    ]);

    $response = $this
        ->withHeaders([
            'X-RelayForge-Key' => 'testing-key',
            'Idempotency-Key' => 'invoice-1001-created',
        ])
        ->postJson('/api/v1/events', [
            'name' => 'invoice.created',
            'payload' => ['invoice_id' => 1001],
        ]);

    $response
        ->assertAccepted()
        ->assertJsonPath('meta.idempotent_replay', false);

    $this->assertDatabaseCount('events', 1);
    $this->assertDatabaseCount('deliveries', 1);

    Queue::assertPushed(DeliverWebhook::class);
});

it('returns the original event for a repeated idempotency key', function (): void {
    $headers = [
        'X-RelayForge-Key' => 'testing-key',
        'Idempotency-Key' => 'stable-request-key',
    ];

    $payload = [
        'name' => 'customer.updated',
        'payload' => ['customer_id' => 42],
    ];

    $first = $this->withHeaders($headers)->postJson('/api/v1/events', $payload);
    $second = $this->withHeaders($headers)->postJson('/api/v1/events', $payload);

    $second
        ->assertOk()
        ->assertJsonPath('data.id', $first->json('data.id'))
        ->assertJsonPath('meta.idempotent_replay', true);

    $this->assertDatabaseCount('events', 1);
});

it('rejects an invalid api key', function (): void {
    $this->postJson('/api/v1/events', [
        'name' => 'invoice.created',
        'payload' => [],
    ])->assertUnauthorized();
});
