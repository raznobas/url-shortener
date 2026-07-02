<?php

declare(strict_types=1);

namespace App\Contracts\ShortLinks;

use App\Exceptions\ShortLinks\ShortCodeGenerationException;

interface ShortCodeGeneratorInterface
{
    /**
     * Generate a unique short code.
     *
     * @throws ShortCodeGenerationException
     */
    public function generate(): string;
}
