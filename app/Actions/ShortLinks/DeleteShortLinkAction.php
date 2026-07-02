<?php

declare(strict_types=1);

namespace App\Actions\ShortLinks;

use App\Models\ShortLink;

class DeleteShortLinkAction
{
    /**
     * Soft delete a short link.
     */
    public function execute(ShortLink $shortLink): void
    {
        $shortLink->delete();
    }
}
