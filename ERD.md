# Entity Relationship Diagram (ERD)

The diagram below matches the migrations in `database/migrations` (MySQL 8). Fetched data such as news, weather and
exchange rates is **not** stored in the database; it is requested from external APIs and cached.

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id (owns)"
    users |o--o{ shipments : "created_by"
    carriers ||--o{ shipments : "carrier_id"
    locations ||--o{ shipments : "origin_id"
    locations ||--o{ shipments : "destination_id"
    shipments ||--o{ shipment_items : "has"
    shipments ||--o{ tracking_events : "has (append-only)"
    shipments ||--o{ shipment_exceptions : "has"
    locations |o--o{ tracking_events : "location_id"
    users |o--o{ tracking_events : "created_by"
    users |o--o{ shipment_exceptions : "reported_by / resolved_by"
    users ||--o{ notifications : "receives"
    shipments |o--o{ notifications : "about"
    users |o--o{ audit_logs : "actor"

    users {
        bigint id PK
        string name
        string email UK
        string username UK "nullable"
        string password "hashed"
        string role "admin | operator | customer"
        string company "nullable"
    }
    carriers {
        bigint id PK
        string name UK
        string code UK
        string contact_email "nullable"
        boolean is_active
    }
    locations {
        bigint id PK
        string name
        string city
        string country
        string country_code "nullable, ISO-2"
        string type "PORT | AIRPORT | WAREHOUSE | HUB | CITY"
        decimal latitude
        decimal longitude
    }
    shipments {
        bigint id PK
        string shipment_number UK
        string transport_mode "sea | air | land"
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_id FK
        bigint destination_id FK
        bigint created_by FK "nullable"
        string cargo_type
        decimal weight_kg
        decimal volume_cbm "nullable"
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival "nullable"
        datetime actual_arrival "nullable"
        string status
        boolean is_delayed
        decimal delay_hours
        string delay_severity "nullable"
        text delay_reason "nullable"
        string vessel_name "sea"
        string container_number "sea"
        string flight_number "air"
        string airline "air"
        string vehicle_number "land"
        string driver_name "land"
        datetime deleted_at "soft delete"
    }
    shipment_items {
        bigint id PK
        bigint shipment_id FK
        string description
        int quantity
        decimal weight_kg "nullable"
    }
    tracking_events {
        bigint id PK
        bigint shipment_id FK
        string event_type
        string status_after "nullable"
        bigint location_id FK "nullable"
        string location_name "nullable"
        decimal latitude "nullable"
        decimal longitude "nullable"
        datetime occurred_at
        text description "nullable"
        boolean is_exception
        bigint created_by FK "nullable"
    }
    shipment_exceptions {
        bigint id PK
        bigint shipment_id FK
        string type
        string severity
        string status
        text description "nullable"
        datetime detected_at
        datetime resolved_at "nullable"
        bigint reported_by FK "nullable"
        bigint resolved_by FK "nullable"
        text resolution_notes "nullable"
    }
    notifications {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK "nullable"
        string type
        string title
        text message
        timestamp read_at "nullable"
    }
    audit_logs {
        bigint id PK
        bigint user_id FK "nullable"
        string action
        string entity_type
        bigint entity_id "nullable"
        json old_values "nullable"
        json new_values "nullable"
        string ip_address "nullable"
        timestamp created_at
    }
```

`password_reset_tokens` and `personal_access_tokens` (Laravel Sanctum) are framework tables and are omitted from the diagram.

## Cardinality and delete behaviour

| Relationship | Cardinality | On delete | Why |
|---|---|---|---|
| users → shipments (`customer_id`) | 1 : N | RESTRICT | A customer owns many shipments; ownership drives authorization. A customer with shipments cannot be deleted. |
| users → shipments (`created_by`) | 1 : N (optional) | SET NULL | Keep the shipment even if the staff account is removed. |
| carriers → shipments | 1 : N | RESTRICT | A carrier is reused by many shipments; deactivate (`is_active`) instead of deleting. |
| locations → shipments (`origin_id`) | 1 : N | RESTRICT | One location can be the origin of many shipments. |
| locations → shipments (`destination_id`) | 1 : N | RESTRICT | The same location can also be the destination of many others, hence two foreign keys. |
| shipments → shipment_items | 1 : N | CASCADE | Item lines are meaningless without their shipment. |
| shipments → tracking_events | 1 : N | CASCADE | Tracking history belongs to one shipment; it is append-only (no update/delete in the application). |
| shipments → shipment_exceptions | 1 : N | CASCADE | An exception always concerns one shipment. |
| locations → tracking_events | 0..1 : N | SET NULL | An event may be recorded with only coordinates and a free-text place name. |
| users → notifications | 1 : N | CASCADE | Notifications belong to their recipient. |
| shipments → notifications | 0..1 : N | SET NULL | Some notifications are not tied to a shipment. |
| users → audit_logs | 0..1 : N | SET NULL | The audit trail must survive account deletion. |

## Design decisions

| Decision | Reason |
|---|---|
| `tracking_events` is a separate **hasMany** table, not columns on `shipments` | Tracking is history. A new status adds a row and never overwrites an old one; the timeline is the ordered list of rows. |
| Soft delete only on `shipments` | Shipments are referenced by history, exceptions and audit logs. Other tables are reference data or logs. |
| `RESTRICT` on customer / carrier / location | Prevents orphaned shipments. The UI explains why deletion is blocked. |
| Status, type, severity and role stored as **strings**, validated by PHP backed enums | Portable between MySQL and the SQLite test database, and the status state machine stays in code (`ShipmentStatus`). |
| **Transport mode as one table with nullable mode-specific columns** (`vessel_name`, `flight_number`, `vehicle_number`, ...) | Sea, air and land shipments share the same lifecycle, tracking and delay logic. A single table keeps queries and the dashboard simple. The service layer clears the fields of the other modes. Trade-off: some columns are empty for each mode. The alternative (one table per mode) would duplicate the lifecycle. |
| Delay fields (`is_delayed`, `delay_hours`, `delay_severity`, `delay_reason`) stored on `shipments` | They are derived values computed by `EtaService` whenever the ETA or an event changes. Storing them makes dashboard counts, filters and sorting cheap and keeps the reason that was used. |
| `locations.country_code` | Used to show country flags and keep the country consistent. |
| `users.username` (unique, nullable) | Allows login with email **or** username. |
| Indexes: `shipments(status)`, `(is_delayed)`, `(expected_arrival)`, `(transport_mode)`, `(carrier_id, status)`, `tracking_events(shipment_id, occurred_at)`, `shipment_exceptions(status)`, `notifications(user_id, read_at)`, `audit_logs(entity_type, entity_id)` | Support dashboard counts, filters, sorting, the timeline and notification badges. |
| Unique: `users.email`, `users.username`, `carriers.name`, `carriers.code`, `shipments.shipment_number`, `locations(name, city, country)` | Business identifiers must not be duplicated. |
