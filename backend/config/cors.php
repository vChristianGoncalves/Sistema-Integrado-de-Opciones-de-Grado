<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Orígenes del frontend, separados por coma (CORS_ALLOWED_ORIGINS en .env).
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:5173'))))),

    // Expresiones regulares opcionales (CORS_ALLOWED_ORIGIN_PATTERNS, separadas por coma), p. ej. para las vistas
    // previas de Vercel: #^https://sia-og-[a-z0-9-]+\.vercel\.app$# . No usar un patrón para todo *.vercel.app.
    'allowed_origins_patterns' => array_values(array_filter(array_map('trim', explode(',', env('CORS_ALLOWED_ORIGIN_PATTERNS', ''))))),

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // true solo si se usa Sanctum con cookies (VITE_API_WITH_CREDENTIALS=true en el frontend).
    'supports_credentials' => (bool) env('CORS_SUPPORTS_CREDENTIALS', false),

];
