<?php

namespace App\Jobs;

use App\Models\Delivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class DeliverWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public readonly string $deliveryId)
    {
        $this->onQueue('webhooks');
    }

    public function backoff(): array
    {
        return [10, 30, 120, 600];
    }

    public function handle(): void
    {
        $delivery = Delivery::query()
            ->with(['event', 'endpoint'])
            ->findOrFail($this->deliveryId);

        if ($delivery->status === Delivery::STATUS_DELIVERED) {
            return;
        }

        $delivery->update([
            'status' => Delivery::STATUS_PROCESSING,
            'attempts' => $delivery->attempts + 1,
            'last_attempted_at' => now(),
        ]);

        $body = json_encode([
            'id' => $delivery->event->id,
            'name' => $delivery->event->name,
            'created_at' => $delivery->event->created_at->toISOString(),
            'payload' => $delivery->event->payload,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        $signature = hash_hmac('sha256', $body, $delivery->endpoint->secret);

        $response = Http::timeout(10)
            ->withBody($body, 'application/json')
            ->withHeaders([
                'X-RelayForge-Event' => $delivery->event->name,
                'X-RelayForge-Delivery' => $delivery->id,
                'X-RelayForge-Signature' => 'sha256='.$signature,
            ])
            ->post($delivery->endpoint->url);

        $delivery->update([
            'response_status' => $response->status(),
            'response_body' => mb_substr($response->body(), 0, 4000),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException("Webhook responded with HTTP {$response->status()}.");
        }

        $delivery->update([
            'status' => Delivery::STATUS_DELIVERED,
            'delivered_at' => now(),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        Delivery::query()->whereKey($this->deliveryId)->update([
            'status' => Delivery::STATUS_FAILED,
        ]);
    }
}
