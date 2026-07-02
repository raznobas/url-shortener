<?php

declare(strict_types=1);

namespace App\DTO\Statistics;

use Carbon\CarbonImmutable;

readonly class StoreClickData
{
    /**
     * Create a click statistic data object.
     */
    public function __construct(
        public int $shortLinkId,
        public string $ipAddress,
        public ?string $userAgent,
        public ?string $referer,
        public CarbonImmutable $clickedAt,
    ) {}
}
