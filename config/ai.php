<?php

return [
    // Base URL of the Python FastAPI microservice (docker-compose default below).
    'service_url' => env('AI_SERVICE_URL', 'http://localhost:8001'),

    // Shared secret used for service-to-service auth between Laravel and the AI service.
    // Both sides must agree on this value.
    'service_token' => env('AI_SERVICE_TOKEN', ''),

    // HTTP timeout when calling the AI service from PHP (chat responses can be slow).
    'timeout' => (int) env('AI_SERVICE_TIMEOUT', 60),
];
