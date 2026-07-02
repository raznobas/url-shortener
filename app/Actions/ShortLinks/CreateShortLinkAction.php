<?php

declare(strict_types=1);

namespace App\Actions\ShortLinks;

use App\Contracts\ShortLinks\ShortCodeGeneratorInterface;
use App\DTO\ShortLinks\CreateShortLinkData;
use App\Exceptions\ShortLinks\ShortCodeGenerationException;
use App\Models\ShortLink;
use Illuminate\Database\UniqueConstraintViolationException;

class CreateShortLinkAction
{
    public function __construct(
        private readonly ShortCodeGeneratorInterface $shortCodeGenerator,
        private readonly int $maxPersistAttempts = 3,
    ) {}

    /**
     * Create a short link for the given user.
     *
     * @throws ShortCodeGenerationException
     */
    public function execute(CreateShortLinkData $data): ShortLink
    {
        for ($attempt = 1; $attempt <= $this->maxPersistAttempts; $attempt++) {
            try {
                return $data->user->shortLinks()->create([
                    'original_url' => $data->originalUrl,
                    'code' => $this->shortCodeGenerator->generate(),
                ]);
            } catch (UniqueConstraintViolationException) {
                if ($attempt === $this->maxPersistAttempts) {
                    throw ShortCodeGenerationException::attemptsExhausted($this->maxPersistAttempts);
                }
            }
        }

        throw ShortCodeGenerationException::attemptsExhausted($this->maxPersistAttempts);
    }
}
