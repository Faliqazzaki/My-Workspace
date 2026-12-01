<?php

return [
    'selection' => [
        'limit' => 3,
        'per_source' => 2,
        'days' => 3,
        'recency_points' => 10,
        'keyword_points' => 2,

        // Kata kunci dan bobotnya bisa diubah tanpa menyentuh logika selector.
        'keywords' => [
            'ai' => 3,
            'artificial intelligence' => 3,
            'software' => 2,
            'security' => 2,
            'open source' => 2,
            'framework' => 2,
            'laravel' => 2,
            'javascript' => 1,
        ],
    ],
];
