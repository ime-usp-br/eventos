<?php

return [

    'defenses' => [
        'lock_ttl' => (int) env('IMPORT_DEFENSES_LOCK_TTL', 3600),
        'timeout' => (int) env('IMPORT_DEFENSES_TIMEOUT', 300),
        'retry_attempts' => (int) env('IMPORT_DEFENSES_RETRY_ATTEMPTS', 3),
        'retry_sleep_ms' => (int) env('IMPORT_DEFENSES_RETRY_SLEEP_MS', 1000),
    ],

];
