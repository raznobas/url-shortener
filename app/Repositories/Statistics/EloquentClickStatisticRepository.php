<?php

declare(strict_types=1);

namespace App\Repositories\Statistics;

use App\Contracts\Statistics\ClickStatisticRepositoryInterface;
use App\DTO\Statistics\StoreClickData;
use App\Models\ShortLink;
use App\Models\ShortLinkClick;

class EloquentClickStatisticRepository implements ClickStatisticRepositoryInterface
{
    /**
     * Store click statistic row.
     */
    public function store(StoreClickData $data): ShortLinkClick
    {
        return ShortLinkClick::query()->create([
            'short_link_id' => $data->shortLinkId,
            'ip_address' => $data->ipAddress,
            'user_agent' => $data->userAgent,
            'referer' => $data->referer,
            'clicked_at' => $data->clickedAt,
        ]);
    }

    /**
     * Count clicks for a short link.
     */
    public function countForLink(ShortLink $shortLink): int
    {
        return $shortLink->clicks()->count();
    }
}
