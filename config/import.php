<?php

return [

    'defenses' => [
        'lock_ttl' => (int) env('IMPORT_DEFENSES_LOCK_TTL', 3600),
        'timeout' => (int) env('IMPORT_DEFENSES_TIMEOUT', 300),
        'retry_attempts' => (int) env('IMPORT_DEFENSES_RETRY_ATTEMPTS', 3),
        'retry_sleep_ms' => (int) env('IMPORT_DEFENSES_RETRY_SLEEP_MS', 1000),

        'levels' => [
            'ME' => 'Mestrado',
            'DO' => 'Doutorado',
            'DD' => 'Doutorado Direto',
        ],

        'courses' => [
            'Matemática Aplicada' => 'MAP',
            'Estatística' => 'MAE',
            'Probabilidade e Estatística' => 'MAE',
            'Ciência da Computação' => 'MAC',
            'Mestrado Profissional em Ensino de Matemática' => 'MPEM',
            'Ensino de Matemática' => 'MPEM',
            'Bioinformática' => 'BIOINFO',
            'Matemática' => 'MAT',
        ],
    ],

];
