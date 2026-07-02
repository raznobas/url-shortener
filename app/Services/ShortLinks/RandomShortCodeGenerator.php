<?php

declare(strict_types=1);

namespace App\Services\ShortLinks;

use App\Contracts\ShortLinks\ShortCodeGeneratorInterface;
use App\Exceptions\ShortLinks\ShortCodeGenerationException;
use App\Models\ShortLink;

class RandomShortCodeGenerator implements ShortCodeGeneratorInterface
{
    private const ALPHABET = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public function __construct(
        private readonly int $length = 7,
        private readonly int $maxAttempts = 10,
    ) {}

    /**
     * Generate a unique short code.
     *
     * @throws ShortCodeGenerationException
     */
    public function generate(): string
    {
        for ($attempt = 1; $attempt <= $this->maxAttempts; $attempt++) {
            $code = $this->randomCode();

            if (! ShortLink::query()->where('code', $code)->exists()) {
                return $code;
            }
        }

        throw ShortCodeGenerationException::attemptsExhausted($this->maxAttempts);
    }

    /**
     * Generate a random code from the configured alphabet.
     */
    private function randomCode(): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;
        $code = '';

        for ($i = 0; $i < $this->length; $i++) {
            $code .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return $code;
    }
}
