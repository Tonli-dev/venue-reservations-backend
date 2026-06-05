# VenueReserve Demo API

Laravel API for the VenueReserve portfolio demo. It provides event CRUD, event image upload, reservations, public guest reservation requests, seeded table zones, and token-based admin login.

## Demo Credentials

- Email: `admin@venuereserve.test`
- Password: `VenueReserve123!`

## Local Setup

Install PHP dependencies:

```bash
composer install
```

Create the local environment file:

```bash
cp .env.example .env
```

Create the SQLite database file:

```bash
touch database/database.sqlite
```

Generate an app key:

```bash
php artisan key:generate
```

Migrate and seed demo data:

```bash
php artisan migrate:fresh --seed
```

Start the API on port `8011`:

```bash
composer run serve
```

Equivalent command:

```bash
php artisan serve --host=0.0.0.0 --port=8011
```

## Frontend

The Angular frontend should run from:

```text
/Users/antonio/Code/table-reservations-demo-app
```

Frontend URL:

```text
http://localhost:4211
```

CORS is configured for `http://localhost:4211` and `http://127.0.0.1:4211`.

## Seed Data

The default seed creates:

- One admin user with the credentials above.
- Three upcoming demo events.
- `96` main-floor tables.
- `10` VIP balcony tables.
- Sample confirmed and temporary reservations across multiple events and zones.

## Public API Routes

- `POST /api/login`
- `GET /api/events/upcoming`
- `GET /api/events/{event}/reservations`
- `POST /api/events/{event}/reservations`
- `GET /api/tables`
- `GET /api/event-images/{file}`

## Admin API Routes

These require a bearer token from `POST /api/login`.

- `GET /api/user-details`
- `POST /api/logout`
- `GET /api/events`
- `POST /api/events`
- `GET /api/events/{event}`
- `PUT /api/events/{event}`
- `DELETE /api/events/{event}`
- `POST /api/events/{event}/upload-image`
- `DELETE /api/events/{event}/delete-image`
- `GET /api/reservations`
- `POST /api/reservations`
- `PUT /api/reservations/{reservation}`
- `DELETE /api/reservations/{reservation}`

## Checks

Run tests:

```bash
php artisan test
```

Check routes:

```bash
php artisan route:list
```
