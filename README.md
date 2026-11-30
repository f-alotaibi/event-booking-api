# Event Booking API

A REST API where organizers create events with a fixed number of seats and users book them.

Symfony 7.4 · PHP 8.4 · MySQL 8.4 · Docker Compose

## Getting started

```sh
composer install
make env-gen ENV=dev   # creates .env.dev with random secrets
make up ENV=dev        # builds and starts the stack
```

On the first start the app creates its JWT keys and runs the migrations.

| URL | What |
|---|---|
| http://localhost:8000/api/doc | Swagger UI (dev only; every environment serves the raw document at `/api/doc.json`) |
| http://localhost:8025 | Mailpit (catches outgoing emails) |

Stop the stack with `make down ENV=dev`.

## Using the API

1. `POST /api/auth/register` with `email`, `password` and `name`. Everyone starts as a regular user.
   To make someone an organizer, run
   `docker compose --env-file .env.<env> exec app bin/console app:user:grant-organizer <email>`,
   and `app:user:grant-attendee <email>` demotes them again.
2. `POST /api/auth/login` with `email` and `password`; the response contains a `token`.
3. Send it as `Authorization: Bearer <token>`.

| Endpoint | Who |
|---|---|
| `GET /api/events`, `GET /api/events/{id}` | anyone |
| `POST /api/events` | organizers |
| `PUT /api/events/{id}` | the event's organizer |
| `POST /api/events/{id}/cancel` | the event's organizer |
| `POST /api/events/{id}/bookings` | logged-in users |
| `GET /api/bookings` | logged-in users (their own bookings) |
| `POST /api/bookings/{id}/cancel` | the booking's owner |

Booking rules:
- A user may hold at most 5 seats per event.
- An event can't be overbooked.
- Bookings can't be made or cancelled after the event starts.
- Organizers can't book their own events.
- Cancelling an event cancels every booking on it and emails each attendee; a cancelled event stays visible (`cancelledAt` is set) but can't be booked or edited.

Errors are JSON: `{"code": 409, "message": "Not enough seats available: requested 2, only 1 left."}`.
A broken rule returns 409, and invalid input returns 422 with the failing fields under `violations`.

## Checks

Run them in the test stack, the same way CI does:

```sh
make env-gen ENV=test
make up ENV=test
make check   # code style, PHPStan, tests
```

Also available: `make test`, `make phpstan`, `make cs`, `make cs-fix`.

CI (`.github/workflows/ci.yml`) runs the same steps on every push and pull request.

## How it works

- **No overbooking.** Booking, cancelling and editing an event first lock the event row (`SELECT ... FOR UPDATE`), so parallel requests for the same event run one at a time. As a backstop, database `CHECK` constraints reject more booked seats than capacity. `ConcurrentBookingTest` fires real parallel requests to prove it.
- **Confirmation emails are asynchronous.** A booking queues a message (Messenger, stored in MySQL), and the `worker` container sends the email, so the request doesn't wait for it. Failed sends are retried 3 times.
- **Environments.** `.env.dist` is the only committed env file, and each stack reads its own `.env.<env>`. `compose.override.yaml` (source mounted, Mailpit) applies to every environment except prod, and prod uses `compose.yaml` alone. MySQL isn't published to the host.

## Production

```sh
make env-gen ENV=prod
# edit .env.prod: set MAILER_DSN to a real SMTP server
make up ENV=prod
```
