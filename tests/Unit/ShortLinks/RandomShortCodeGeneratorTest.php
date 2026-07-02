<?php

declare(strict_types=1);

namespace Tests\Unit\ShortLinks;

use App\Exceptions\ShortLinks\ShortCodeGenerationException;
use App\Models\ShortLink;
use App\Services\ShortLinks\RandomShortCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RandomShortCodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_code_with_expected_format(): void
    {
        $code = (new RandomShortCodeGenerator)->generate();

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{7}$/', $code);
    }

    public function test_it_throws_after_attempts_are_exhausted(): void
    {
        ShortLink::factory()->create(['code' => '']);

        $this->expectException(ShortCodeGenerationException::class);

        (new RandomShortCodeGenerator(length: 0, maxAttempts: 1))->generate();
    }
}
