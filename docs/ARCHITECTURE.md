# Architecture

```mermaid
flowchart LR
    B[Browser: Blade + Tailwind + Fetch + Leaflet + Chart.js] --> R[Routes + Middleware<br/>auth / auth:sanctum / role / throttle / SetLocale / ReadOnlyViewer / CatchUpSimulation]
    API[API client / Postman] --> R
    R --> C[Controllers<br/>thin HTTP layer]
    C --> FR[Form Requests<br/>validation + authorize]
    C --> P[Policies / Gate]
    C --> S[Service layer]
    S --> M[Eloquent models]
    M --> DB[(MySQL)]
    S --> X[HTTP Client]
    X --> W[Open-Meteo weather]
    X --> G[Nominatim geocoding]
    C --> MT[DashboardOverviewController]
    MT --> N[NOAA Aviation Weather METAR]
    B -. browser calls .-> O[OSRM public router]
    S --> PDF[barryvdh/laravel-dompdf]
```

| Layer | Classes | Responsibility |
|---|---|---|
| Routes / middleware | `routes/web.php`, `routes/api.php`, `EnsureRole`, `SetLocale`, `ReadOnlyViewer`, `CatchUpSimulation` | auth (session / Sanctum), role gate, rate limit, language, read-only Viewer mode, demo simulation catch-up |
| Controllers | `Web\*`, `Api\*`, `DashboardOverviewController` | translate HTTP <-> service calls, no business rules |
| Form Requests | `Store*Request`, `Update*Request`, `ShipmentFilterRequest` | validation and first authorization check |
| Policies | `ShipmentPolicy` | who may view / update / delete / add tracking |
| Services | `ShipmentService`, `TrackingService`, `EtaService`, `ForecastService`, `ExceptionService`, `NotificationService`, `AuditService`, `DashboardService`, `ReportService`, `SimulationService`, `RouteGeometry`, `WeatherService`, `GeocodingService` | all business rules and transactions |
| Models | `User`, `Shipment`, `ShipmentItem`, `TrackingEvent`, `ShipmentException`, `Carrier`, `Location`, `AppNotification`, `AuditLog` | relations, casts, scopes (`visibleTo`, `filter`, `sortBy`) |
| Enums | `ShipmentStatus`, `ExceptionType`, `ExceptionStatus`, `Severity` | fixed value sets used by services and validation |
| Console | `SimulateShipments`, `DiagnoseSimulation` | auto-shipping demo (`cargotrace:simulate`) and diagnostics |

The same services are used by the web UI and the REST API, so a rule (for example the status state machine) exists in exactly one place.

## External services
| Service | Called from | Purpose |
|---|---|---|
| Open-Meteo | `WeatherService` (server) and the dashboard (browser) | weather on the shipment page and conditions panel (informational only) |
| Nominatim (OpenStreetMap) | `GeocodingService` (server) | geocoding in the admin location form |
| NOAA Aviation Weather METAR | `DashboardOverviewController` (server, cached 10 min) | airport conditions on the dashboard |
| OSRM public router | browser (Leaflet route layer) | real road routes for road shipments |
| OpenStreetMap tiles | browser (Leaflet) | base map |

Every server-side call goes through the Laravel HTTP Client with a timeout and handles HTTP errors and empty data.

## Request flow example: add tracking event
1. `POST /api/shipments/{id}/tracking` -> `auth:sanctum` -> `TrackingController@store`
2. `StoreTrackingEventRequest`: validates fields and checks `ShipmentPolicy::addTracking`
3. `TrackingService::addEvent` (DB transaction, row lock): terminal check -> time rules -> state-machine check -> insert event -> update shipment snapshot -> `EtaService::refresh` -> notifications -> audit log
4. A broken rule throws `BusinessRuleException` -> `422` JSON (API) or redirect with flash error (web)

## Request flow example: download report PDF
1. `GET reports/pdf` (web) -> `auth` + `verified` -> `ReportController`
2. `ReportService` applies the same filters as the report page, limited to the user's own shipments for customers
3. `barryvdh/laravel-dompdf` renders the PDF in the language chosen by `SetLocale` / `PdfLang`
4. `AuditService` writes the download to the audit log
5. A Viewer-mode visitor is blocked by `ReadOnlyViewer` before reaching the controller

## Access model
| Actor | Entry | Scope |
|---|---|---|
| Administrator | web / API | all modules, master data, users, audit log |
| Logistics Operator | web / API | shipments, tracking, exceptions, reports |
| Customer | web / API | own shipments, confirm receipt, reports |
| Viewer (read-only demo) | web only, session flag `is_viewer`, no database account | GET only; create/edit pages, PDF download, Users and Audit log are blocked |