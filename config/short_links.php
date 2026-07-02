<?php

declare(strict_types=1);

return [
    'code_generation' => [
        'length' => (int) env('SHORT_LINK_CODE_LENGTH', 7),
        'lookup_attempts' => (int) env('SHORT_LINK_CODE_LOOKUP_ATTEMPTS', 10),
        'persist_attempts' => (int) env('SHORT_LINK_CODE_PERSIST_ATTEMPTS', 3),
    ],

    'clicks' => [
        'per_page' => (int) env('SHORT_LINK_CLICKS_PER_PAGE', 50),
    ],
];
