<?php

return [
    'key' => env('GOQRIS_API_KEY'),
    'secret' => env('GOQRIS_WEBHOOK_SECRET'),
    'project' => env('GOQRIS_PROJECT'),
    'amount' => (int) env('GOQRIS_TRIAL_AMOUNT', 1000),
];
