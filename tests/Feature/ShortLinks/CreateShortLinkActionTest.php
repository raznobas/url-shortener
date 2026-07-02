<?php

declare(strict_types=1);

namespace Tests\Feature\ShortLinks;

use App\Actions\ShortLinks\CreateShortLinkAction;
use App\Contracts\ShortLinks\ShortCodeGeneratorInterface;
use App\DTO\ShortLinks\CreateShortLinkData;
use App\Exceptions\ShortLinks\ShortCodeGenerationException;
use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateShortLinkActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_retries_with_a_new_code_when_insert_hits_unique_constraint(): void
    {
        $user = User::factory()->create();
        ShortLink::factory()->create(['code' => 'Taken01']);

        $shortLink = (new CreateShortLinkAction(new SequenceShortCodeGenerator([
            'Taken01',
            'Fresh01',
        ])))->execute(new CreateShortLinkData(
            user: $user,
            originalUrl: 'https://laravel.com/docs',
        ));

        $this->assertSame('Fresh01', $shortLink->code);
        $this->assertDatabaseHas('short_links', [
            'user_id' => $user->id,
            'code' => 'Fresh01',
        ]);
    }

    public function test_it_throws_domain_exception_after_persist_attempts_are_exhausted(): void
    {
        $user = User::factory()->create();
        ShortLink::factory()->create(['code' => 'Taken01']);

        $this->expectException(ShortCodeGenerationException::class);

        (new CreateShortLinkAction(new SequenceShortCodeGenerator([
            'Taken01',
            'Taken01',
            'Taken01',
        ])))->execute(new CreateShortLinkData(
            user: $user,
            originalUrl: 'https://laravel.com/docs',
        ));
    }
}

final class SequenceShortCodeGenerator implements ShortCodeGeneratorInterface
{
    /**
     * @param  list<string>  $codes
     */
    public function __construct(
        private array $codes,
    ) {}

    public function generate(): string
    {
        return array_shift($this->codes) ?? 'Fallback';
    }
}
