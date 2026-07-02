<?php

declare(strict_types=1);

namespace Tests\Feature\Jobs;

use App\Contracts\Statistics\ClickStatisticRepositoryInterface;
use App\Jobs\StoreShortLinkClickJob;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreShortLinkClickJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_stores_click_statistics(): void
    {
        $shortLink = ShortLink::factory()->create();

        $job = new StoreShortLinkClickJob(
            shortLinkId: $shortLink->id,
            ipAddress: '127.0.0.1',
            userAgent: 'PHPUnit Browser',
            referer: 'https://example.com',
            clickedAt: '2026-07-01T10:00:00+00:00',
        );

        $job->handle(app(ClickStatisticRepositoryInterface::class));

        $this->assertDatabaseHas('short_link_clicks', [
            'short_link_id' => $shortLink->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit Browser',
            'referer' => 'https://example.com',
        ]);
    }

    public function test_job_has_production_retry_backoff_sequence(): void
    {
        $job = new StoreShortLinkClickJob(
            shortLinkId: 1,
            ipAddress: '127.0.0.1',
            userAgent: null,
            referer: null,
            clickedAt: '2026-07-01T10:00:00+00:00',
        );

        $this->assertSame([10, 30, 60], $job->backoff());
    }
}
