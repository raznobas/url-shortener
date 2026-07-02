<?php

declare(strict_types=1);

namespace App\Rules\ShortLinks;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidOriginalUrl implements ValidationRule
{
    private readonly ?string $applicationOrigin;

    public function __construct(
        ?string $applicationUrl,
    ) {
        $this->applicationOrigin = $this->normalizeOrigin($applicationUrl);
    }

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The :attribute must be a valid HTTP or HTTPS URL.');

            return;
        }

        $origin = $this->normalizeOrigin($value);

        if ($origin === null) {
            $fail('The :attribute must be a valid HTTP or HTTPS URL.');

            return;
        }

        if ($this->applicationOrigin !== null && $origin === $this->applicationOrigin) {
            $fail('The :attribute cannot point to this application.');
        }
    }

    /**
     * Normalize a URL to scheme://host[:port] for self-link detection.
     */
    private function normalizeOrigin(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $scheme = parse_url(trim($url), PHP_URL_SCHEME);
        $host = parse_url(trim($url), PHP_URL_HOST);
        $port = parse_url(trim($url), PHP_URL_PORT);

        if (! in_array($scheme, ['http', 'https'], true) || ! is_string($host) || $host === '') {
            return null;
        }

        $normalized = strtolower($scheme).'://'.strtolower($host);

        if (is_int($port)) {
            $normalized .= ':'.$port;
        }

        return $normalized;
    }
}
