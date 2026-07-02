<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\ShortLinks\CreateShortLinkAction;
use App\Contracts\ShortLinks\ShortCodeGeneratorInterface;
use App\Contracts\Statistics\ClickStatisticRepositoryInterface;
use App\Repositories\Statistics\EloquentClickStatisticRepository;
use App\Services\ShortLinks\RandomShortCodeGenerator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ShortCodeGeneratorInterface::class, function (): RandomShortCodeGenerator {
            return new RandomShortCodeGenerator(
                length: (int) config('short_links.code_generation.length', 7),
                maxAttempts: (int) config('short_links.code_generation.lookup_attempts', 10),
            );
        });
        $this->app->bind(CreateShortLinkAction::class, function (): CreateShortLinkAction {
            return new CreateShortLinkAction(
                shortCodeGenerator: $this->app->make(ShortCodeGeneratorInterface::class),
                maxPersistAttempts: (int) config('short_links.code_generation.persist_attempts', 3),
            );
        });
        $this->app->bind(ClickStatisticRepositoryInterface::class, EloquentClickStatisticRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('short-links-create', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('short-links-redirect', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });
    }
}
