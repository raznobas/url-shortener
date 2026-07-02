<?php

declare(strict_types=1);

namespace App\Contracts\Statistics;

use App\DTO\Statistics\StoreClickData;
use App\Models\ShortLink;
use App\Models\ShortLinkClick;

interface ClickStatisticRepositoryInterface
{
    /**
     * Store click statistic row.
     */
    public function store(StoreClickData $data): ShortLinkClick;

    /**
     * Count clicks for a short link.
     */
    public function countForLink(ShortLink $shortLink): int;
}
