# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is a Laravel web application that lets logistics companies and their customers manage shipments, follow
tracking timelines on a map, detect delays with deterministic rules and manage exceptions. It covers sea, air and land
freight. Individual final project for **Web Programming 2 (UAS)**.

## Live demo

**https://cargotraceuas-pemograman-web-production.up.railway.app**

| Role | Username | Password |
|---|---|---|
| Administrator | `admin` | `password` |
| Logistics Operator | `operator` | `password` |
| Customer | `customer` | `password` |

(The email forms `admin@ca rgotrace.test`, `operator@cargotrace.test` and `customer@cargotrace.test` also work.)
All data in the demo is synthetic.

- Source code: this repository
- API base URL: `https://cargotraceuas-pemograman-web-production.up.railway.app/api`

## Table of contents

1. [Problem](#problem)
2. [Features](#features)
3. [Screenshots](#screenshots)
4. [Roles and permissions](#roles-and-permissions)
5. [Business rules](#business-rules)
6. [Scenario configuration](#scenario-configuration)
7. [Tech stack](#tech-stack)
8. [Architecture](#architecture)
9. [Data model](#data-model)
10. [Getting started](#getting-started)
11. [Environment variables](#environment-variables)
12. [Running the tests](#running-the-tests)
13. [REST API](#rest-api)
14. [Demo walkthrough](#demo-walkthrough)
15. [Deployment](#deployment)
16. [Security](#security)
17. [Project structure](#project-structure)
18. [Documentation](#documentation)
19. [Known limitations and future work](#known-limitations-and-future-work)
20. [Attribution](#attribution)

## Problem

- Shipment information is scattered and hard to monitor.
- Customers do not know the latest status and travel history of their cargo.
- Delays and exceptions are not visible in one place.
- Operators need a dashboard to prioritise follow-up actions.

## Features

**Required features (project brief)**

- **Role-based access control** enforced on the server for every route, page and API endpoint.
- **Shipment lifecycle** `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED` (plus `CANCELLED`), validated in the
  backend. Terminal statuses cannot be reopened.
- **Tracking events** are append-only history. The timeline is chronological, exception events are highlighted, and
  the current location is the latest event that has coordinates.
- **ETA and delay rules**: delay duration, a configurable threshold, severity LOW / MEDIUM / HIGH, and the reason and values used are shown.
- **Exception management**: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`,
  `DOCUMENTATION_ISSUE`, with severity, `OPEN → INVESTIGATING → RESOLVED`, and detection/resolution times.
- **Maps** with Leaflet and OpenStreetMap: origin, destination and tracking points, popups, attribution.
- **External APIs** through the Laravel HTTP Client, with timeout, error and empty-data handling.
- **Dashboard** built from database data, plus search, filters, sorting and server-side pagination.
- **In-app notifications** and an **audit log** (actor, action, time, entity, old and new values).
- **REST API** (Laravel Sanctum) with JSON, correct status codes, validation, authorization, pagination and a consistent error format.

**Additional features**

- **Sea / Air / Land freight** with mode-specific data (vessel and container, flight and airline, vehicle and driver),
  mode filters and a Transport Management page.
- **World tracking map**: large interactive map, status and mode filters, tracking-number search, fullscreen, mode
  icons and status colours. Positions are **last reported locations** taken from tracking events, not real-time GPS.
  The reported path (solid line) and the estimated route (dashed line) are drawn differently.
- **8-stage journey stepper** (created, picked up, departed, in transit, transit hub, customs, out for delivery,
  delivered). *Delivered* is only marked done when the shipment status is `DELIVERED`.
- **Weather** at the origin, last reported position and destination of a shipment, plus a city/country weather lookup
  (OpenWeatherMap when a key is configured, otherwise Open-Meteo).
- **News** with search, categories, thumbnails and auto-refreshing headlines (public Bing News and Google News RSS feeds).
- **Currency exchange** with a converter and a comparison table (ECB reference rates via Frankfurter), with country flags.
- Customers, Carriers, Reports, Settings, user management, CSV export, login with email or username, password reset.
- Responsive dark "glass" theme with a light/dark toggle, toasts, confirmation dialogs and loading states.

## Screenshots

| Login | Dashboard |
|---|---|
| ![Login](docs/screenshots/01-login.png) | ![Dashboard](docs/screenshots/02-dashboard.png) |

| World tracking map | Shipment detail and journey |
|---|---|
| ![Tracking](docs/screenshots/03-tracking.png) | ![Shipment detail](docs/screenshots/04-shipment-detail.png) |

| Automated tests | API in Postman |
|---|---|
| ![Tests](docs/screenshots/05-tests.png) | ![Postman](docs/screenshots/06-postman.png) |

## Roles and permissions

| Role | Can do |
|---|---|
| Administrator | Manage users, carriers and locations; see all shipments, the dashboard and the audit log |
| Logistics Operator | Create and update shipments, add tracking events, manage exceptions, see operational shipments |
| Customer | See only their own shipments: status, ETA, timeline, route map, notifications and relevant exceptions |

Authorization is checked on the server (policies, form requests and the `role` middleware), not only by hiding buttons.

## Business rules

**Allowed status transitions**

| From | To |
|---|---|
| `CREATED` | `BOOKED`, `CANCELLED` |
| `BOOKED` | `PICKED_UP`, `CANCELLED` |
| `PICKED_UP` | `IN_TRANSIT` |
| `IN_TRANSIT` | `DELIVERED` |
| `DELIVERED`, `CANCELLED` | none (terminal) |

Status never changes through the edit form. It only changes through tracking events, so every change is validated
and recorded in the history. Event times must not go backwards or into the future.

**Delay rule**

```
delay_hours = (actual arrival, otherwise estimated arrival) - expected arrival
is_delayed  = delay_hours > 0 AND delay_hours >= DELAY_THRESHOLD_HOURS    (default 12)
severity    = LOW (<= 6h) | MEDIUM (<= 24h) | HIGH (> 24h)                (configurable)
```

The shipment page shows the reason text, for example: *"ETA 2026-11-27 10:00 is 20.00h after expected arrival ...
Threshold 12h => DELAYED. Severity MEDIUM ..."*. Set `DELAY_THRESHOLD_HOURS=0` to flag any ETA later than the expected arrival.

## Scenario configuration

The delay rules are parameters, not hard-coded values, so the scenario can be changed without touching the code:

| Parameter | Default | Where |
|---|---|---|
| Delay threshold | 12 hours | `DELAY_THRESHOLD_HOURS` in `.env` |
| Severity bands | LOW ≤ 6 h, MEDIUM ≤ 24 h, HIGH > 24 h | `DELAY_LOW_MAX_HOURS`, `DELAY_MEDIUM_MAX_HOURS` |
| Demo routes | Southeast Asia → Europe sea freight, plus air and land demo shipments | `database/seeders/` |

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2+, Laravel 12, Eloquent ORM, migrations and seeders |
| Database | MySQL 8 (SQLite in-memory for tests) |
| Auth | Laravel session auth (web) and Laravel Sanctum tokens (API) |
| Frontend | Blade templates, Tailwind CSS (Play CDN), vanilla JavaScript + Fetch API |
| Maps and charts | Leaflet.js with OpenStreetMap, Chart.js |
| Integrations | Laravel HTTP Client: Nominatim, Open-Meteo / OpenWeatherMap, Frankfurter (ECB rates), Bing / Google News RSS |
| Quality | PHPUnit feature and unit tests, Postman collection |
| Delivery | Git and GitHub, Docker (optional), GitHub Actions (CI), Railway |

## Architecture

```
Browser -> Routes + Middleware -> Controllers -> Service Layer -> Eloquent Models -> MySQL
                                                      |
                                                      +--> HTTP Client -> external APIs
```

HTTP handling is separated from business logic. Controllers only read the request and return a view or JSON.

| Service | Responsibility |
|---|---|
| `ShipmentService` | Create, update and delete shipments, number generation, search/filter/sort/pagination, audit |
| `TrackingService` | Append events, validate time order and status transitions, set the actual arrival |
| `EtaService` | ETA and delay rules, severity and the explanation text |
| `ExceptionService` | Exception lifecycle, timeline events and notifications |
| `JourneyService` | Builds the 8-stage journey from real tracking events |
| `DashboardService`, `TrackingMapService` | Dashboard and map data from the database |
| `GeocodingService`, `WeatherService`, `WeatherForecastService`, `CurrencyService`, `NewsService` | External APIs with timeouts, error handling and caching |
| `AuditService`, `NotificationService` | Audit trail and in-app notifications |

More detail and a diagram: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## Data model

The database has nine application tables: `users`, `carriers`, `locations`, `shipments`, `shipment_items`,
`tracking_events`, `shipment_exceptions`, `notifications` and `audit_logs`.


Key design decisions:

- `tracking_events` is a separate one-to-many table and is **append-only**, so a new status never overwrites history.
- `shipments` references `locations` twice (`origin_id`, `destination_id`) because one location can be the origin of
  many shipments and the destination of many others.
- Customers, carriers and locations use `RESTRICT` on delete, so a shipment can never lose them. Shipments use soft deletes.
- Sea, air and land share one `shipments` table with nullable mode-specific columns, because they share the same
  lifecycle, tracking and delay logic.
- Delay fields on `shipments` are derived values computed by `EtaService`, so dashboard counts and filters stay cheap.

Full diagram with all columns: [docs/images/ERD-full.png](docs/images/ERD-full.png). Details, cardinality and delete
behaviour: [docs/ERD.md](docs/ERD.md). Every column: [docs/DATA_DICTIONARY.md](docs/DATA_DICTIONARY.md).

## Getting started

### Prerequisites

- PHP 8.2 or newer with the extensions `mbstring`, `pdo_mysql`, `fileinfo`, `zip`
- Composer 2
- MySQL 8 (or MariaDB)
- Internet access in the browser (Tailwind, Chart.js, Leaflet, fonts, map tiles and flags are loaded from public CDNs)

### Installation

```bash
git clone https://github.com/<your-username>/<your-repository>.git
cd <your-repository>
composer install
cp .env.example .env
php artisan key:generate
```

Create an empty MySQL database, then edit `.env`:

```
DB_DATABASE=your_database
DB_USERNAME=root
DB_PASSWORD=
```

Create the tables and load the demo data, then start the server:

```bash
php artisan migrate --seed
php artisan serve
```

Open `http://localhost:8000` and sign in with the demo accounts listed above.
On Windows PowerShell, run the commands one per line instead of chaining them with `&&`.

### Demo data

`php artisan migrate --seed` creates users for all three roles, carriers, ports, airports and hubs, and sea, air and
land shipments with tracking events and exceptions. The data is **synthetic but consistent** (fixed random seed). It is
created through the real services, so the business rules, delay calculation, notifications and audit log behave exactly
as they do in production. Run the seeder only once on a database, because it creates new demo shipments every time.

To reset everything locally: `php artisan migrate:fresh --seed` (this deletes all data).

### Docker (optional)

Set `DB_DATABASE=cargotrace` and `DB_PASSWORD=secret` in `.env`, then:

```bash
docker compose up --build
```

The app is available at `http://localhost:8000` (the container runs the migrations on start). Load the demo data with
`docker compose exec app php artisan db:seed`.

## Environment variables

Copy `.env.example` to `.env`. Real keys and passwords must only live in `.env`, which is excluded from git.

| Variable | Purpose |
|---|---|
| `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_KEY` | Standard Laravel settings. Use `APP_ENV=production` and `APP_DEBUG=false` in production |
| `APP_TIMEZONE` | Application time zone (default `Asia/Jakarta`) |
| `DB_*` | MySQL connection |
| `DELAY_THRESHOLD_HOURS` | Hours of delay after which a shipment is flagged delayed (default 12) |
| `DELAY_LOW_MAX_HOURS`, `DELAY_MEDIUM_MAX_HOURS` | Severity bands (default 6 and 24) |
| `OPENWEATHER_API_KEY` | Optional. Free key from openweathermap.org. When empty, Open-Meteo (no key) is used |
| `CURRENCY_BASE_URL` | Exchange-rate API (default Frankfurter, no key required) |
| `GEOCODING_USER_AGENT` | Identifies the application to Nominatim, as its usage policy requires |
| `EXTERNAL_API_TIMEOUT` | Timeout in seconds for external API calls (default 5) |
| `SHOW_DEMO_ACCOUNTS` | Show or hide the one-click demo accounts on the login page |

## Running the tests

```bash
php artisan test
```

All tests pass (see the screenshot above). The suite uses an in-memory SQLite database and covers:

- **Authentication**: valid and invalid login, login with username, guests redirected, API tokens, registration always creating a customer.
- **Shipments**: CRUD, validation (422), mass-assignment protection, authorization per role, soft delete, filters and pagination.
- **Tracking**: valid transitions, invalid status jumps, terminal statuses, time-order validation, history is never overwritten.
- **ETA and delay rules**: threshold, severity bands, configurable threshold, actual arrival precedence, reason text.
- **Exceptions**: lifecycle, invalid transitions and permissions.
- **Transport modes, journey stepper and map data**: scoping per customer and the last-reported position.
- **External APIs** (success, empty result, HTTP error, timeout) using `Http::fake`: geocoding, weather, currency and news.
- **Page access**: customers and operators are blocked from staff and admin pages.

A GitHub Actions workflow (`.github/workflows/ci.yml`) runs the same suite on every push.

## REST API

Base path `/api`, JSON only, `Authorization: Bearer <token>` (Laravel Sanctum, tokens expire after 24 hours).
Full reference: [docs/API.md](docs/API.md). Postman collection: [postman/CargoTrace.postman_collection.json](postman/CargoTrace.postman_collection.json)
(import it, set the `base_url` variable, run **Login** first; the token is stored automatically).

```bash
# 1. Log in and copy the token from the response
curl -X POST https://cargotraceuas-pemograman-web-production.up.railway.app/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"operator@cargotrace.test","password":"password"}'

# 2. Use the token
curl https://cargotraceuas-pemograman-web-production.up.railway.app/api/shipments \
  -H "Accept: application/json" -H "Authorization: Bearer <token>"
```

| Area | Endpoints |
|---|---|
| Auth | `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/user` |
| Shipments | `GET`, `POST /api/shipments`; `GET`, `PUT`, `PATCH`, `DELETE /api/shipments/{id}` |
| Tracking | `GET`, `POST /api/shipments/{id}/tracking` |
| Exceptions | `GET`, `POST /api/shipments/{id}/exceptions`; `PATCH /api/exceptions/{id}` |
| Reference data | `GET`, `POST /api/carriers`; `GET`, `POST /api/locations` |
| Dashboard | `GET /api/dashboard` |

Conventions: `200`/`201` success, `401` unauthenticated, `403` forbidden, `404` not found, `422` validation or invalid
status transition, `429` rate limited. Errors use `{"message": "...", "errors": {...}}` and never include stack traces.
List endpoints support server-side filters (`q`, `status`, `mode`, `customer_id`, `carrier_id`, `origin_id`,
`destination_id`, `from`, `to`, `delayed`), sorting (`sort`, `dir`) and pagination (`per_page`, `page`).

## Demo walkthrough

A suggested path through the application:

1. Sign in as **operator**. Open **Shipments → New shipment**, choose a transport mode (sea, air or land), and set an expected arrival.
2. Open the new shipment and add tracking events: `BOOKED → PICKED_UP → IN_TRANSIT`, with locations. Try to jump straight
   to `DELIVERED`: the backend rejects it with a validation error.
3. Look at the **journey stepper**, the **timeline** and the **route map** on the shipment page.
4. Update the ETA so that it is more than 12 hours after the expected arrival: the shipment is flagged **DELAYED**, the
   reason text appears and notifications are created.
5. Report an **exception** and move it through `INVESTIGATING → RESOLVED`.
6. Open **Tracking**, select the shipment and see its position, route and the weather at the origin, last reported position and destination.
7. Open the **Dashboard** and **Reports**: the numbers come from the database.
8. Sign in as **customer**: only their own shipments are visible, and opening an admin URL returns **403**.
9. In Postman: log in, list shipments, add a tracking event, and try an invalid status transition (`422`).

## Deployment

The application is deployed on **Railway** from this GitHub repository, with a Railway **MySQL** database service:

**https://cargotraceuas-pemograman-web-production.up.railway.app**

Typical steps for deploying your own copy on Railway:

1. Push the repository to GitHub and create a Railway project from it.
2. Add a **MySQL** service to the project.
3. Set the service variables:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY=<output of php artisan key:generate --show>`, `APP_URL=<your Railway URL>`
   - `DB_CONNECTION=mysql` and `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` taken from the MySQL service
   - `LOG_CHANNEL=stderr` (so logs appear in Railway), and optionally `OPENWEATHER_API_KEY`
4. Generate a public domain for the service.
5. Create the schema and the demo data once: `php artisan migrate --force --seed`.
6. Verify the login page, the dashboard, the tracking map, the API and the external integrations.

For any other host: point the web root to `public/`, run `composer install --no-dev --optimize-autoloader`, create a
production `.env`, run the migrations, and make `storage/` and `bootstrap/cache/` writable. A `Dockerfile` and
`docker-compose.yml` are included for container-based setups.

## Security

- Password hashing, authentication middleware and server-side authorization (policies, form requests, `role` middleware).
- Form-request validation on every write, including the API.
- CSRF protection, escaped Blade output, and safe JSON injection into scripts (XSS prevention).
- Eloquent / parameterised queries (SQL injection prevention).
- Mass-assignment protection: `status`, the delay fields, `shipment_number` and `role` are not fillable.
- Rate limiting on login and API routes; API tokens expire.
- CSV export guards against formula injection; external images and links are validated.
- No stack traces in API errors. `.env` and API keys are never committed.

## Project structure

```
app/
  Enums/              ShipmentStatus (state machine), TransportMode, Role, ExceptionType, ...
  Http/Controllers/   Web controllers, and Api/ for the REST API
  Http/Requests/      Form requests (validation and authorization)
  Models/  Policies/  Eloquent models and authorization policies
  Services/           Business logic and external API clients
config/               Application config, including config/cargotrace.php (delay rules)
database/             migrations, factories, seeders
docs/                 ERD, data dictionary, architecture, API reference, attribution, images
postman/              Postman collection
resources/views/      Blade templates (layouts, components, pages)
routes/               web.php and api.php
tests/                Feature and Unit tests
```

## Documentation

| Document | Description |
|---|---|
| [docs/ERD.md](docs/ERD.md) | Entity relationship diagram, cardinality and design decisions |
| [docs/DATA_DICTIONARY.md](docs/DATA_DICTIONARY.md) | Tables, columns, enumerations and derived values |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Architecture diagram and layer responsibilities |
| [docs/API.md](docs/API.md) | REST API reference |
| [postman/CargoTrace.postman_collection.json](postman/CargoTrace.postman_collection.json) | Postman collection |
| [docs/ATTRIBUTION.md](docs/ATTRIBUTION.md) | Libraries, data sources, tools and AI assistance |

## Known limitations and future work

- Tailwind CSS, Chart.js, Leaflet, fonts, map tiles and flags are loaded from CDNs. Compile the assets with Vite for a hardened production build.
- Positions come from reported tracking events. There is no real-time GPS, AIS or flight-data feed, so the map shows the last reported location and an estimated route.
- Notifications are in-app only. Email notifications are future work.
- There is no special procedure for reopening a delivered shipment.
- The news feeds (Bing and Google News RSS) are unofficial and may change or fail. The UI shows an error state instead of fake news.
- Currency rates are daily ECB reference rates, not live market quotes.
- Reports are computed in PHP, which is fine for demo-sized data. Use SQL aggregates for large datasets.
- OpenStreetMap tiles and Nominatim are meant for light usage. Use a commercial provider for heavy traffic.
- The public demo uses simple demo passwords on synthetic data. Use strong passwords and disable `SHOW_DEMO_ACCOUNTS` in a real deployment.
- Possible next steps: email notifications, a freight-cost estimate per shipment, and a queue for external API calls.

## Attribution

Third-party libraries, data sources and tools are listed in [docs/ATTRIBUTION.md](docs/ATTRIBUTION.md): Laravel, Sanctum,
Tailwind CSS, Chart.js, Leaflet, Lucide icons, OpenStreetMap, Nominatim, Open-Meteo, OpenWeatherMap, Frankfurter (ECB),
Bing and Google News RSS, flagcdn and the Inter font. No third-party application repository was copied.
The demo data is synthetic.

**AI assistance disclosure:** an AI assistant (Claude, by Anthropic) was used during development to help generate and
revise code, tests and documentation. The author reviewed, ran and tested all the code in this repository and can explain it.

---

Web Programming 2 — UAS Final Project · Built with Laravel.
