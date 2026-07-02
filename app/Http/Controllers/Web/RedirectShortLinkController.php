<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\ShortLinks\ResolveShortLinkAction;
use App\Http\Controllers\Controller;
use App\Jobs\StoreShortLinkClickJob;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RedirectShortLinkController extends Controller
{
    /**
     * Resolve a short code and redirect to its original URL.
     */
    public function __invoke(string $code, Request $request, ResolveShortLinkAction $resolveShortLink): RedirectResponse
    {
        $shortLink = $resolveShortLink->execute($code);

        StoreShortLinkClickJob::dispatch(
            shortLinkId: $shortLink->id,
            ipAddress: (string) $request->ip(),
            userAgent: $request->userAgent(),
            referer: $request->headers->get('referer'),
            clickedAt: CarbonImmutable::now()->toISOString(),
        );

        return redirect()->away($shortLink->original_url);
    }
}
