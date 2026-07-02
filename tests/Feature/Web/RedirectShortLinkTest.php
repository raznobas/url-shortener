<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Jobs\StoreShortLinkClickJob;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RedirectShortLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_short_code_redirects_to_original_url_and_dispatches_click_job(): void
    {
        Queue::fake();

        $shortLink = ShortLink::factory()->create([
            'original_url' => 'https://laravel.com/docs',
            'code' => 'AbC123x',
        ]);

        $this->get('/'.$shortLink->code)
            ->assertRedirect('https://laravel.com/docs');

        Queue::assertPushedOn('clicks', StoreShortLinkClickJob::class, function (StoreShortLinkClickJob $job) use ($shortLink): bool {
            return $job->shortLinkId === $shortLink->id;
        });
    }

    public function test_unknown_short_code_returns_not_found(): void
    {
        Queue::fake();

        $this->get('/missing')
            ->assertNotFound();

        Queue::assertNothingPushed();
    }

    public function test_soft_deleted_short_link_does_not_redirect(): void
    {
        Queue::fake();

        $shortLink = ShortLink::factory()->create([
            'code' => 'DeL123x',
        ]);

        $shortLink->delete();

        $this->get('/'.$shortLink->code)
            ->assertNotFound();

        Queue::assertNothingPushed();
    }
}
