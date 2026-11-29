<?php

return [
    // Shared timeout (seconds) for every outgoing HTTP request.
    'http_timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),

    // Open-Meteo (no API key required for non-commercial use).
    // If you switch to a keyed provider, put the key in .env -> WEATHER_API_KEY.
    'weather' => [
        'base_url' => env('WEATHER_BASE_URL', 'https://api.open-meteo.com/v1/forecast'),
        'api_key' => env('WEATHER_API_KEY'),
    ],

    // Routing API (OSRM): real road geometry used to move the cargo along the route. No key needed for the public server.
    // Any OSRM-compatible server works: set ROUTING_BASE_URL (e.g. your own OSRM host) in .env.
    'routing' => [
        'base_url' => rtrim(env('ROUTING_BASE_URL', 'https://router.project-osrm.org/route/v1/driving'), '/'),
    ],

    // Nominatim (OpenStreetMap geocoding). Policy: identify your app via User-Agent, max 1 req/s, cache results.
    'geocoding' => [
        'base_url' => env('GEOCODING_BASE_URL', 'https://nominatim.openstreetmap.org/search'),
        'user_agent' => env('GEOCODING_USER_AGENT', 'CargoTrace-UAS/1.0'),
    ],

];
