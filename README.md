# RelayForge

Reliable webhook delivery infrastructure built with Laravel, PostgreSQL, and Redis.

RelayForge accepts application events, persists them before delivery, signs outbound webhooks, and processes deliveries asynchronously. The project is designed to demonstrate production backend patterns: durable ingestion, queue-based processing, retries, idempotency, observability, and testable boundaries.

## MVP Capabilities

- REST API for event ingestion
- Configurable webhook endpoints and subscribed event names
- Durable events and delivery-attempt records
- Redis-backed asynchronous delivery
- HMAC SHA-256 payload signatures
- Retry with exponential backoff
- API-key protection for ingestion routes
- PostgreSQL persistence
- Pest feature and job tests
- Docker Compose development environment
- GitHub Actions CI

## Architecture

```mermaid
flowchart TD
    A[Client application] -->|POST /api/v1/events| B[Laravel API]
    B --> C[(PostgreSQL)]
    B --> D[Redis queue]
    D --> E[Delivery worker]
    E -->|Signed webhook| F[Consumer endpoint]
    E --> C
```

The API acknowledges an event only after it is stored. A delivery record is created for every active endpoint subscribed to that event. Workers deliver the payload independently, keeping client latency separate from consumer availability.

## Delivery Lifecycle

`pending → processing → delivered`

Failed attempts remain queryable and are retried by the queue using exponential backoff. After the final attempt, the delivery is marked `failed`.

Outbound requests include:

- `X-RelayForge-Event`
- `X-RelayForge-Delivery`
- `X-RelayForge-Signature` — `sha256=<hex digest>`

The signature is generated from the exact JSON request body using the endpoint secret.

## Local Setup

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

The API is available at `http://localhost:8080`.

Create an endpoint through Tinker during the first milestone:

```bash
docker compose exec app php artisan tinker
```

```php
App\Models\Endpoint::create([
    'name' => 'Local consumer',
    'url' => 'https://example.com/webhooks',
    'secret' => 'replace-me',
    'events' => ['invoice.created'],
    'is_active' => true,
]);
```

Publish an event:

```bash
curl -X POST http://localhost:8080/api/v1/events \
  -H 'Content-Type: application/json' \
  -H 'X-RelayForge-Key: local-development-key' \
  -H 'Idempotency-Key: order-1001-created' \
  -d '{"name":"invoice.created","payload":{"invoice_id":1001,"amount":2500}}'
```

## Testing

```bash
docker compose exec app php artisan test
```

## Roadmap

- [x] Durable event ingestion
- [x] Queue-based signed delivery
- [x] Retry policy and delivery state
- [x] Automated tests and CI
- [ ] Endpoint management API
- [ ] Dead-letter replay API
- [ ] Multi-tenant accounts and scoped API keys
- [ ] Delivery metrics and searchable logs
- [ ] OpenAPI documentation
- [ ] Inertia and Vue operations dashboard

## License

MIT
