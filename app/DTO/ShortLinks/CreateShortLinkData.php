<?php

declare(strict_types=1);

namespace App\DTO\ShortLinks;

use App\Models\User;

readonly class CreateShortLinkData
{
    /**
     * Create a short link data object.
     */
    public function __construct(
        public User $user,
        public string $originalUrl,
    ) {}
}
