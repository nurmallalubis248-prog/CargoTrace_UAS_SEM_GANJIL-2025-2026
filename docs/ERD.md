# Entity Relationship Diagram

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string role
        timestamp created_at
        timestamp updated_at
    }

    personal_access_tokens {
        bigint id PK
        string tokenable_type
        bigint tokenable_id "polymorphic, no DB foreign key"
        text name
        string token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }

    password_reset_tokens {
        string email PK
        string token
        timestamp created_at
    }

    carriers {
        bigint id PK
        string name
        string code UK
        string transport_mode
        string contact_email
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    locations {
        bigint id PK
        string name
        string code UK
        string country
        string type
        decimal latitude
        decimal longitude
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    shipments {
        bigint id PK
        string shipment_number UK
        string reference_number
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_id FK
        bigint destination_id FK
        bigint created_by FK
        string cargo_type
        decimal weight_kg
        decimal volume_cbm
        datetime expected_departure_at
        datetime expected_arrival_at
        datetime estimated_arrival_at
        datetime actual_arrival_at
        string current_status
        decimal current_latitude
        decimal current_longitude
        string current_location_label
        datetime last_event_at
        boolean is_delayed
        decimal delay_hours
        string delay_severity
        timestamp deleted_at
        timestamp created_at
        timestamp updated_at
    }

    shipment_items {
        bigint id PK
        bigint shipment_id FK
        string description
        int quantity
        decimal weight_kg
        decimal volume_cbm
        timestamp created_at
        timestamp updated_at
    }

    tracking_events {
        bigint id PK
        bigint shipment_id FK
        string event_type
        string status
        bigint location_id FK
        string location_label
        decimal latitude
        decimal longitude
        datetime occurred_at
        text description
        boolean is_exception
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
    }

    shipment_exceptions {
        bigint id PK
        bigint shipment_id FK
        string type
        string severity
        string status
        text description
        datetime detected_at
        datetime resolved_at
        text resolution_notes
        bigint reported_by FK
        timestamp created_at
        timestamp updated_at
    }

    notifications {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string type
        string message
        timestamp read_at
        timestamp created_at
        timestamp updated_at
    }

    audit_logs {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        json changes
        string ip_address
        timestamp created_at
        timestamp updated_at
    }

    users ||--o{ personal_access_tokens : "tokenable (polymorphic, Sanctum API)"
    users ||--o{ shipments : "customer_id (owns, restrict)"
    users ||--o{ shipments : "created_by (creates, restrict)"
    carriers ||--o{ shipments : "carrier_id (restrict)"
    locations ||--o{ shipments : "origin_id (restrict)"
    locations ||--o{ shipments : "destination_id (restrict)"
    shipments ||--o{ shipment_items : "has (cascade)"
    shipments ||--o{ tracking_events : "has immutable history (cascade)"
    shipments ||--o{ shipment_exceptions : "has (cascade)"
    locations ||--o{ tracking_events : "location_id (nullable, set null)"
    users ||--o{ tracking_events : "created_by (nullable, set null)"
    users ||--o{ shipment_exceptions : "reported_by (nullable, set null)"
    users ||--o{ notifications : "user_id (cascade)"
    shipments ||--o{ notifications : "shipment_id (nullable, cascade)"
    users ||--o{ audit_logs : "user_id (nullable, set null)"
```

`password_reset_tokens` is a standalone Laravel table (keyed by e-mail) and has no foreign key. The Viewer (read-only demo) mode has no table: it is a session flag with a virtual user.

## Cardinality
| Relationship | Cardinality | On delete |
|---|---|---|
| user (customer) - shipment | 1 : N | restrict (a user with shipments cannot be deleted) |
| user (creator) - shipment | 1 : N | restrict |
| carrier - shipment | 1 : N | restrict |
| location - shipment (origin) | 1 : N | restrict |
| location - shipment (destination) | 1 : N | restrict |
| shipment - shipment_items | 1 : N | cascade |
| shipment - tracking_events | 1 : N | cascade |
| shipment - shipment_exceptions | 1 : N | cascade |
| shipment - notifications | 1 : N (optional) | cascade |
| location - tracking_events | 1 : N (optional) | set null |
| user - tracking_events (creator) | 1 : N (optional) | set null |
| user - shipment_exceptions (reporter) | 1 : N (optional) | set null |
| user - notifications | 1 : N | cascade |
| user - audit_logs | 1 : N (optional) | set null |
| user - personal_access_tokens | 1 : N (polymorphic) | handled by Sanctum |

All relations are one-to-many, so no pivot table is needed. A shipment has exactly one customer, one carrier, one origin and one destination.

## Design decisions
- **Restrict on master data.** Customers, carriers and locations that are used by shipments cannot be deleted. Carriers and locations are deactivated (`is_active`) instead.
- **Soft delete on shipments.** `shipments.deleted_at` keeps the history; the cascades above apply only if a shipment is permanently removed.
- **Append-only tracking history.** `tracking_events` rows are never updated (`TrackingEvent::booted()` blocks updates), so the timeline is a reliable record.
- **Snapshot columns on `shipments`.** `current_status`, `current_latitude/longitude`, `current_location_label`, `last_event_at`, `is_delayed`, `delay_hours` and `delay_severity` are copies of the latest event and the `EtaService` result. They make lists, filters and the dashboard fast in plain SQL; the events remain the source of truth.
- **Audit and notifications keep their history.** `audit_logs.user_id` is set to null (not cascaded) when a user disappears, so the log is not lost.
- **Indexes** follow the queries: `shipments.current_status`, `is_delayed`, `expected_arrival_at`, `reference_number`; `tracking_events (shipment_id, occurred_at)`; `shipment_exceptions (shipment_id, status)`; `notifications (user_id, read_at)`; `audit_logs (entity_type, entity_id)` and `created_at`.