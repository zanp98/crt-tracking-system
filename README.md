# CRT Tracking System

Concrete implementation of a small real-time backend system with:

- HTTP tracking ingestion endpoint
- PostgreSQL-backed account validation and event persistence
- RabbitMQ pub/sub for asynchronous propagation
- Resilient CLI consumer with filtering, optional aggregation, and reconnect loop
- Required SQL query for unique accounts in last week
- Unit + integration tests

## Architecture

```text
HTTP Client
   |
   v
Tracking API (GET /{accountId}?data=...)
   | \
   |  \-- PostgreSQL (accounts + tracking_events)
   |
   v
RabbitMQ exchange (tracking.events)
   |
   v
CLI Subscriber (filter/aggregate/reconnect)
```

## Project Structure

- `public/index.php`: HTTP endpoint
- `src/`: core domain, repositories, service, messaging
- `bin/consume.php`: resilient CLI subscriber
- `bin/unique_accounts_last_week.php`: runtime query helper
- `db/init/*.sql`: schema + seed
- `db/queries/unique_accounts_last_week.sql`: required SQL query
- `docs/architecture.md`: Mermaid architecture diagram
- `tests/Unit`: unit tests
- `tests/Integration`: integration tests

## API

### Endpoint

`GET /{accountId}?data={data}`

Example:

```bash
curl "http://localhost:8080/acc-100?data=sample-event"
```

Response:

```json
{
  "accepted": true,
  "message": "event accepted"
}
```

Behavior:

- validates `data` is present
- checks `accounts` table for active account
- persists accepted event in `tracking_events`
- publishes event payload to RabbitMQ exchange

Published event shape:

```json
{
  "accountId": "acc-100",
  "timestamp": "2026-03-09T10:15:30+00:00",
  "data": "sample-event"
}
```

## Run

### End-to-end flow (copy/paste)

### 1. Start the stack

```bash
docker compose up --build -d
```

### 2. Verify the API is up

```bash
curl "http://localhost:8080/health"
```

Expected response:

```json
{"status":"ok"}
```

### 3. Watch subscriber output

```bash
docker compose logs -f cli
```

Keep this running in one terminal.

### 4. Send events (second terminal)

Accepted (active account):

```bash
curl "http://localhost:8080/acc-100?data=hello-active"
```

Rejected (inactive account from seed data):

```bash
curl "http://localhost:8080/acc-200?data=hello-inactive"
```

Invalid (missing data):

```bash
curl "http://localhost:8080/acc-100"
```

You should see only accepted events arrive in the `cli` logs.

### 5. Try optional CLI modes

Optional consumer modes:

```bash
docker compose run --rm cli php bin/consume.php --account-id=acc-100
docker compose run --rm cli php bin/consume.php --aggregate-seconds=10
```

### 6. Verify DB weekly unique-account query

```bash
docker compose run --rm php php bin/unique_accounts_last_week.php
```

Or directly via SQL:

```sql
SELECT COUNT(DISTINCT account_id) AS unique_accounts_last_week
FROM tracking_events
WHERE received_at >= NOW() - INTERVAL '7 days';
```

### 7. Stop everything

```bash
docker compose down -v
```

## Load Testing (500 / 1000 req/s)

This project includes a `k6` script at `loadtest/tracking.js` that sends constant-rate GET requests to:

`/{accountId}?data=...`

If you changed PHP-FPM or PHP runtime settings, rebuild first:

```bash
docker compose down
docker compose build --no-cache php cli
docker compose up -d
```

### Run at 500 req/s

```bash
docker compose up --build -d
docker compose --profile loadtest run --rm -e RATE=500 -e DURATION=30s k6
```

### Run at 1000 req/s

```bash
docker compose --profile loadtest run --rm -e RATE=1000 -e DURATION=30s k6
```

Read the k6 summary:

- `http_reqs`: total processed requests
- `http_req_failed`: failed request ratio
- `http_req_duration`: latency stats (`p95` is most important)

Note: this is a local single-node setup. It validates behavior under load, not final production capacity.

## Tests

### Unit test

- `tests/Unit/TrackingServiceTest.php`
- validates active accounts are accepted and inactive accounts are rejected

### Integration test

- `tests/Integration/PostgresIntegrationTest.php`
- validates repository behavior against real PostgreSQL

Run tests:

```bash
docker compose run --rm php composer test
```

Integration test requires DB env vars. Run it explicitly with:

```bash
docker compose run --rm \
  -e "TEST_DATABASE_DSN=pgsql:host=db;port=5432;dbname=tracking" \
  -e "TEST_DATABASE_USER=tracking" \
  -e "TEST_DATABASE_PASSWORD=tracking" \
  php vendor/bin/phpunit --filter PostgresIntegrationTest --testdox
```

## Scala Modeling Answer

If implemented in Scala, represent propagated events as an immutable `case class`:

```scala
final case class TrackingEvent(
  accountId: String,
  timestamp: Instant,
  data: String
)
```
