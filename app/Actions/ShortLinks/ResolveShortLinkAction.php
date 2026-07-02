<?php

declare(strict_types=1);

namespace App\Actions\ShortLinks;

use App\Models\ShortLink;

class ResolveShortLinkAction
{
    /**
     * Resolve an active short link by code.
     */
    public function execute(string $code): ShortLink
    {
        return ShortLink::query()
            ->where('code', $code)
            ->firstOrFail();
    }
}
