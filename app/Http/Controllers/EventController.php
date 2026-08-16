<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Jobs\DeliverWebhook;
use App\Models\Delivery;
use App\Models\Endpoint;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EventController extends Controller
{
    public function store(StoreEventRequest $request): JsonResponse
    {
        $idempotencyKey = $request->header('Idempotency-Key');

        if ($idempotencyKey && $existing = Event::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first()) {
            return response()->json([
                'data' => $existing,
                'meta' => ['idempotent_replay' => true],
            ]);
        }

        $event = DB::transaction(function () use ($request, $idempotencyKey): Event {
            $event = Event::query()->create([
                'name' => $request->string('name')->toString(),
                'payload' => $request->validated('payload'),
                'idempotency_key' => $idempotencyKey,
            ]);

            Endpoint::query()
                ->where('is_active', true)
                ->get()
                ->filter(fn (Endpoint $endpoint) => in_array('*', $endpoint->events, true)
                    || in_array($event->name, $endpoint->events, true))
                ->each(function (Endpoint $endpoint) use ($event): void {
                    $delivery = Delivery::query()->create([
                        'event_id' => $event->id,
                        'endpoint_id' => $endpoint->id,
                        'status' => Delivery::STATUS_PENDING,
                    ]);

                    DeliverWebhook::dispatch($delivery->id);
                });

            return $event;
        });

        return response()->json([
            'data' => $event,
            'meta' => ['idempotent_replay' => false],
        ], Response::HTTP_ACCEPTED);
    }
}
