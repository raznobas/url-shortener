<?php

declare(strict_types=1);

namespace App\Exceptions\ShortLinks;

use RuntimeException;

class ShortCodeGenerationException extends RuntimeException
{
    /**
     * Create an exception for exhausted generation attempts.
     */
    public static function attemptsExhausted(int $attempts): self
    {
        return new self("Unable to generate a unique short code after {$attempts} attempts.");
    }
}
