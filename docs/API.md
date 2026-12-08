# REST API

The API is part of the Laravel application (`routes/api.php`); nothing extra has to be deployed.

| | |
|---|---|
| Live base URL | `https://cargotraceuas-pemograman-web-production.up.railway.app/api` |
| Local base URL | `http://localhost:8000/api` |
| Format | JSON only. Send `Accept: application/json` (and `Content-Type: application/json` for bodies). |
| Authentication | Laravel Sanctum bearer token: `Authorization: Bearer <token>`. Tokens expire after 24 hours. |
| Rate limits | 60 requests per minute for authenticated routes, 10 per minute for login/register. |
| Postman | Import `postman/CargoTrace.postman_collection.json`. Every request contains tests. |

## Quick start

```bash
# 1. Log in (demo operator) and copy the "token" value
curl -X POST https://cargotraceuas-pemograman-web-production.up.railway.app/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"operator@cargotrace.test","password":"password"}'

# 2. Call a protected endpoint
curl https://cargotraceuas-pemograman-web-production.up.railway.app/api/shipments?per_page=5 \
  -H "Accept: application/json" -H "Authorization: Bearer <token>"
```

## Endpoints

Roles: **A** = administrator, **O** = logistics operator, **C** = customer (own shipments only).

| Method | Endpoint | Roles | Description |
|---|---|---|---|
| POST | `/register` | public | Create a **customer** account. Returns `201`, the user and a token. |
| POST | `/login` | public | Returns `user` and `token`. Wrong credentials return `422`. |
| POST | `/logout` | A, O, C | Revokes the current token. |
| GET | `/user` | A, O, C | The logged-in user. |
| GET | `/dashboard` | A, O, C | Dashboard metrics (scoped to the user). |
| GET | `/shipments` | A, O, C | Paginated list. Customers only see their own shipments. |
| POST | `/shipments` | A, O | Create a shipment (status starts as `CREATED`). Returns `201`. |
| GET | `/shipments/{id}` | A, O, owner C | Shipment detail. Other customers get `403`. |
| PUT / PATCH | `/shipments/{id}` | A, O (not terminal) | Update master data. Status cannot be set here. |
| DELETE | `/shipments/{id}` | A | Soft delete. |
| GET | `/shipments/{id}/tracking` | A, O, owner C | Timeline and `current_location`. |
| POST | `/shipments/{id}/tracking` | A, O | Append a tracking event. Invalid status jumps return `422`. |
| GET | `/shipments/{id}/exceptions` | A, O, owner C | Exceptions of the shipment. |
| POST | `/shipments/{id}/exceptions` | A, O | Report an exception. |
| PATCH | `/exceptions/{id}` | A, O | Update `status`, `severity` or `resolution_notes`. |
| GET | `/carriers`, `/locations` | A, O, C | Paginated reference data. |
| POST | `/carriers`, `/locations` | A | Create reference data. |

## Shipments

**List filters** (all optional): `q`, `status` (`CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED`,
`CANCELLED` or `DELAYED`), `mode` (`sea`, `air`, `land`), `customer_id`, `carrier_id`, `origin_id`, `destination_id`,
`from`, `to` (expected arrival dates), `delayed` (`1`/`0`), `sort` (`shipment_number`, `status`, `expected_arrival`,
`created_at`, `delay_hours`), `dir` (`asc`/`desc`), `per_page` (1-100) and `page`.

**Create** `POST /shipments`

```json
{
  "transport_mode": "air",
  "flight_number": "GA-880",
  "airline": "Garuda Indonesia Cargo",
  "customer_id": 3,
  "carrier_id": 1,
  "origin_id": 1,
  "destination_id": 9,
  "cargo_type": "Electronics",
  "weight_kg": 1500,
  "volume_cbm": 20,
  "expected_departure": "2026-12-20 08:00:00",
  "expected_arrival": "2026-12-25 08:00:00"
}
```

`transport_mode` is `sea` (default), `air` or `land`. Mode fields: `vessel_name`, `container_number` (sea),
`flight_number`, `airline` (air), `vehicle_number`, `driver_name` (land). Fields of other modes are discarded.
`items` (optional) is a list of `{description, quantity, weight_kg}`.

**Response** `201`

```json
{
  "data": {
    "id": 41,
    "shipment_number": "SHP-2026-482913",
    "status": "CREATED",
    "display_status": "CREATED",
    "transport_mode": "air",
    "asset": { "Flight No.": "GA-880", "Airline": "Garuda Indonesia Cargo" },
    "customer": { "id": 3, "name": "Sarah Johnson", "company": "Global Industries" },
    "carrier": { "id": 1, "name": "FastShip" },
    "expected_arrival": "2026-12-25T08:00:00.000000Z",
    "estimated_arrival": "2026-12-25T08:00:00.000000Z",
    "delay": { "is_delayed": false, "hours": 0, "severity": null, "reason": "ETA ... is on or before expected arrival ... On time." }
  }
}
```

The `delay` object is computed by `EtaService`: `is_delayed`, `hours`, `severity` (`LOW`/`MEDIUM`/`HIGH`) and a
`reason` that states the values and the threshold that were used.

## Tracking events

`POST /shipments/{id}/tracking`

```json
{
  "event_type": "IN_TRANSIT",
  "occurred_at": "2026-12-20 10:30:00",
  "location_id": 5,
  "location_name": "Singapore Changi Airport",
  "latitude": 1.3644,
  "longitude": 103.9915,
  "description": "Flight departed",
  "estimated_arrival": "2026-12-26 08:00:00"
}
```

- `event_type` is required. Status events: `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED`, `CANCELLED`
  (validated against the allowed transitions). Informational events: `LOCATION_UPDATE`, `DEPARTED_ORIGIN`,
  `ARRIVED_AT_HUB`, `DEPARTED_HUB`, `CUSTOMS_CLEARANCE`, `CUSTOMS_CLEARED`, `OUT_FOR_DELIVERY`, `NOTE`.
- All other fields are optional. `latitude` and `longitude` must be sent together. `occurred_at` defaults to now,
  must not be earlier than the previous event and must not be in the future.
- Events are append-only. Terminal shipments (`DELIVERED`, `CANCELLED`) accept no more events.
- `estimated_arrival` updates the ETA and recalculates the delay.

Allowed status transitions: `CREATED → BOOKED | CANCELLED`, `BOOKED → PICKED_UP | CANCELLED`,
`PICKED_UP → IN_TRANSIT`, `IN_TRANSIT → DELIVERED`.

`GET /shipments/{id}/tracking` returns `{ "data": [events], "current_location": {...} }`. `current_location` is the
latest event that has coordinates, i.e. the last **reported** position (not live GPS).

## Exceptions

`POST /shipments/{id}/exceptions`: `type` (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`,
`MISROUTED`, `DOCUMENTATION_ISSUE`), `severity` (`LOW`, `MEDIUM`, `HIGH`), optional `description` and `detected_at`.

`PATCH /exceptions/{id}`: `status` (`OPEN → INVESTIGATING → RESOLVED`, or `OPEN → RESOLVED`), `severity`,
`resolution_notes`. A resolved exception cannot be reopened (`422`).

## Status codes and errors

| Code | Meaning |
|---|---|
| 200 / 201 | Success / created |
| 401 | Missing or invalid token |
| 403 | Authenticated but not allowed (role or ownership) |
| 404 | Resource not found |
| 422 | Validation error or invalid status transition |
| 429 | Rate limit exceeded |
| 500 | Server error (generic message, never a stack trace) |

All errors share one format:

```json
{ "message": "The given data was invalid.", "errors": { "cargo_type": ["The cargo type field is required."] } }
```

`401`, `403`, `404` and `500` return only `{ "message": "..." }`.

## Pagination

List endpoints return Laravel pagination: `data`, `links` (`first`, `last`, `prev`, `next`) and `meta`
(`current_page`, `per_page`, `total`, `last_page`, ...).
