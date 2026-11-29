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
        bigint tokenable_id FK
        text name
        string token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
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

    users ||--o{ personal_access_tokens : "tokenable_id (Sanctum API)"
    users ||--o{ shipments : "customer_id (owns)"
    users ||--o{ shipments : "created_by (creates)"
    carriers ||--o{ shipments : "carrier_id"
    locations ||--o{ shipments : "origin_id"
    locations ||--o{ shipments : "destination_id"
    shipments ||--o{ shipment_items : "has (cascade)"
    shipments ||--o{ tracking_events : "has immutable history (cascade)"
    shipments ||--o{ shipment_exceptions : "has (cascade)"
    locations ||--o{ tracking_events : "location_id (nullable, set null)"
    users ||--o{ tracking_events : "created_by (nullable, set null)"
    users ||--o{ shipment_exceptions : "reported_by (nullable, set null)"
    users ||--o{ notifications : "user_id (cascade)"
    shipments ||--o{ notifications : "shipment_id (nullable, cascade)"
    users ||--o{ audit_logs : "user_id (nullable, set null)"