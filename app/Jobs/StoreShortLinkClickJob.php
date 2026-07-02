<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\Statistics\ClickStatisticRepositoryInterface;
use App\DTO\Statistics\StoreClickData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class StoreShortLinkClickJob implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * Get the retry delay sequence in seconds.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly int $shortLinkId,
        public readonly string $ipAddress,
        public readonly ?string $userAgent,
        public readonly ?string $referer,
        public readonly string $clickedAt,
    ) {
        $this->onQueue('clicks');
    }

    /**
     * Execute the job.
     */
    public function handle(ClickStatisticRepositoryInterface $clickStatistics): void
    {
        $clickStatistics->store(new StoreClickData(
            shortLinkId: $this->shortLinkId,
            ipAddress: Str::limit($this->ipAddress, 45, ''),
            userAgent: $this->userAgent === null ? null : Str::limit($this->userAgent, 512, ''),
            referer: $this->referer === null ? null : Str::limit($this->referer, 2048, ''),
            clickedAt: CarbonImmutable::parse($this->clickedAt),
        ));
    }

    /**
     * Handle a job failure after all retries are exhausted.
     */
    public function failed(Throwable $exception): void
    {
        logger()->error('Failed to store short link click statistic.', [
            'short_link_id' => $this->shortLinkId,
            'error' => $exception->getMessage(),
        ]);
    }
}
