# VenueReserve Demo API

Laravel API for the VenueReserve portfolio demo. It provides public guest reservations, token-based admin login, event CRUD, event image upload, reservation management, and dynamic event-specific venue schemes.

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
php artisan serve --host=0.0.0.0 --port=8011
```

If your local composer scripts are available, this is equivalent:

```bash
composer run serve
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

## Dynamic Scheme Architecture

The demo no longer depends on one global hardcoded table map. Events point to published scheme versions, and reservations point to reservable scheme items.

Core tables:

- `organizations`: account/client boundary.
- `venues`: physical venue under an organization.
- `scheme_templates`: reusable scheme groups such as indoor, outdoor, or arena.
- `scheme_versions`: immutable published/draft versions with canvas metadata.
- `scheme_zones`: visual/business zones within a scheme version.
- `scheme_items`: reservable inventory such as tables, seats, booths, pits, or custom items.
- `scheme_elements`: non-reservable layout pieces such as stage, bar, entrance, restroom, labels, and background areas.
- `venue_scheme_rules`: seasonal default scheme selection rules.
- `events`: now stores `venue_id` and `scheme_version_id`.
- `reservations`: now stores `scheme_item_id`; legacy `table_id` remains temporarily nullable for compatibility.

Published versions are intended to be immutable. Future scheme-builder work should clone a published version to a draft, edit that draft, then publish a new version.

## Seed Data

The default seed creates:

- One organization: `VenueReserve Demo`.
- One venue: `VenueReserve Hall`.
- One admin user with the credentials above.
- Three published scheme versions:
  - `Indoor Multi-Zone Hall`
  - `Summer Outdoor Terrace`
  - `Arena Concert`
- Seasonal default rules:
  - June 1 to August 31 selects the outdoor/summer scheme.
  - September 1 to May 31 selects the indoor scheme.
- Three upcoming demo events:
  - `Rooftop Jazz Night` -> indoor scheme.
  - `Summer Tasting Social` -> outdoor scheme.
  - `Acoustic Dinner Session` -> arena scheme.
- Sample confirmed and temporary reservations keyed by `scheme_item_id`.
- Legacy `tables` rows are still seeded only for transition compatibility.

## Public API Routes

- `POST /api/login`
- `GET /api/events/upcoming`
- `GET /api/events/{event}/scheme`
- `GET /api/events/{event}/reservations`
- `POST /api/events/{event}/reservations`
- `GET /api/tables` legacy compatibility
- `GET /api/event-images/{file}`

Event scheme response includes:

- `event`
- `scheme_version`
- `zones`
- `items`
- `elements`
- `reservations`

## Admin API Routes

These require a bearer token from `POST /api/login`.

- `GET /api/user-details`
- `POST /api/logout`
- `GET /api/venues`
- `GET /api/venues/{venue}/scheme-versions?status=published`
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

Reservation create/update accepts `scheme_item_id` and validates that the item belongs to the selected event scheme, is active, and is reservable.

## Checks

Run tests:

```bash
php artisan test
```

Reset and reseed demo data:

```bash
php artisan migrate:fresh --seed
```

Check routes:

```bash
php artisan route:list
```
