<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Loki Server URL
    |--------------------------------------------------------------------------
    |
    | The URL of your Grafana Loki server.
    | Example: http://10.0.0.50:3100
    |
    */

    'url' => env('LOKI_URL', 'http://localhost:3100'),

    /*
    |--------------------------------------------------------------------------
    | Server Identification
    |--------------------------------------------------------------------------
    |
    | Unique name for this server. Appears as a label in Grafana
    | so you can filter logs per server.
    | Give each server a unique name: web-01, web-02, worker-01, etc.
    |
    */

    'server' => env('LOKI_SERVER', gethostname()),

    /*
    |--------------------------------------------------------------------------
    | Authentication (Basic Auth)
    |--------------------------------------------------------------------------
    |
    | If you placed Loki behind a reverse proxy with basic auth.
    | Leave empty if you don't use authentication.
    |
    */

    'auth' => [
        'user' => env('LOKI_AUTH_USER', ''),
        'password' => env('LOKI_AUTH_PASSWORD', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Extra Labels
    |--------------------------------------------------------------------------
    |
    | Extra labels that are added to every log line.
    | The following labels are ALWAYS sent automatically:
    |   - app (APP_NAME)
    |   - environment (APP_ENV)
    |   - server (LOKI_SERVER)
    |   - level (debug/info/warning/error/etc.)
    |   - channel
    |
    | Here you can add extra labels, e.g.:
    |   'labels' => ['team' => 'backend', 'version' => '2.1.0']
    |
    | Note: Loki performs best with few unique label combinations.
    | Use labels for fixed values (server, app, level).
    | Do NOT use labels for variable values (user_id, request_id).
    | Those belong in the log context.
    |
    */

    'labels' => [],

    /*
    |--------------------------------------------------------------------------
    | Batch Size
    |--------------------------------------------------------------------------
    |
    | Number of log lines that are buffered before being sent to Loki.
    | Higher value = fewer HTTP requests, but more delay.
    |
    | With 20,000 logs/month, 10 is fine. With very high volume you can
    | increase this to 50-100.
    |
    | Remaining logs are always sent when the PHP process ends
    | (end of request).
    |
    */

    'batch_size' => (int) env('LOKI_BATCH_SIZE', 10),

    /*
    |--------------------------------------------------------------------------
    | Timeouts (seconds)
    |--------------------------------------------------------------------------
    |
    | How long Laravel waits for Loki. Keep this short so your app doesn't
    | slow down if Loki is unreachable.
    |
    */

    'timeout' => (float) env('LOKI_TIMEOUT', 5),
    'connect_timeout' => (float) env('LOKI_CONNECT_TIMEOUT', 2),

];
