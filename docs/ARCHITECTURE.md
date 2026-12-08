# Architecture

```mermaid
flowchart LR
    B[Browser / Postman] --> R[Routes + Middleware<br/>auth, role, throttle, CSRF]
    R --> C[Controllers<br/>Web + Api]
    C --> FR[Form Requests<br/>validation + authorize]
    C --> P[Policies / Gates]
    C --> S[Service Layer]
    S --> M[Models / Eloquent]
    M --> DB[(MySQL)]
    S --> EXT[HTTP Client]
    EXT --> A1[Nominatim geocoding]
    EXT --> A2[Open-Meteo / OpenWeatherMap]
    EXT --> A3[Frankfurter - ECB rates]
    EXT --> A4[Bing / Google News RSS]
```

HTTP handling is separated from business logic: controllers read the request, call a service and return a view or JSON.

| Layer | Responsibility |
|---|---|
| Routes + middleware | Authentication (session for the web, Sanctum tokens for the API), the `role:` check, rate limiting, CSRF. |
| Controllers | HTTP only: read the request, call a service, return a view or JSON. No business rules. |
| Form Requests | Input validation and `authorize()` through the policies. |
| Policies | Who may view, update or delete a shipment (customers can only see their own). |
| `ShipmentService` | Create, update and delete, shipment-number generation, search/filter/sort/pagination, audit, keeps only the fields of the selected transport mode. |
| `TrackingService` | Appends tracking events, validates time order and status transitions (state machine in `ShipmentStatus`), sets the actual arrival. |
| `EtaService` | Deterministic ETA and delay rule, severity and the human-readable reason. |
| `ExceptionService` | Exception lifecycle `OPEN -> INVESTIGATING -> RESOLVED`, timeline events and notifications. |
| `JourneyService` | Builds the 8-stage journey stepper from real tracking events. |
| `DashboardService` | Dashboard and report numbers from database queries. |
| `TrackingMapService` | JSON for the world tracking map (last reported positions, paths and events). |
| `GeocodingService`, `WeatherService`, `WeatherForecastService`, `CurrencyService`, `NewsService` | External APIs with timeouts, HTTP-error and empty-result handling, and short-lived caching. They return `null` on failure so the UI shows an error state instead of invented data. |
| `AuditService`, `NotificationService` | Audit trail and in-app notifications. |

## Request flow example: adding a tracking event

1. `POST /shipments/{id}/tracking` (web) or `POST /api/shipments/{id}/tracking` passes authentication and the `role` / policy check.
2. `StoreTrackingEventRequest` validates the input and authorizes the action.
3. `TrackingService::addEvent()` runs inside a database transaction: it locks the shipment, rejects terminal shipments,
   checks the time order, validates the status transition with `ShipmentStatus`, and appends the event.
4. `EtaService::apply()` recalculates the delay fields; `AuditService` and `NotificationService` record and notify.
5. The controller returns a redirect (web) or `201` JSON (API). An invalid transition returns a `422` validation error.

## Delay rule

```
delay_hours = (actual_arrival ?? estimated_arrival) - expected_arrival
is_delayed  = delay_hours > 0 AND delay_hours >= DELAY_THRESHOLD_HOURS   (configurable)
severity    = LOW (<=6h) | MEDIUM (<=24h) | HIGH (>24h)                  (configurable)
```
