<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\ShortLinks\CreateShortLinkAction;
use App\Actions\ShortLinks\DeleteShortLinkAction;
use App\DTO\ShortLinks\CreateShortLinkData;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShortLinks\StoreShortLinkRequest;
use App\Http\Resources\ShortLinkClickResource;
use App\Http\Resources\ShortLinkResource;
use App\Models\ShortLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ShortLinkController extends Controller
{
    /**
     * Display short links owned by the current user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::forUser($request->user())->authorize('viewAny', ShortLink::class);

        $shortLinks = ShortLink::query()
            ->ownedBy($request->user())
            ->withClicksCount()
            ->latest()
            ->paginate();

        return ShortLinkResource::collection($shortLinks);
    }

    /**
     * Store a newly created short link.
     */
    public function store(StoreShortLinkRequest $request, CreateShortLinkAction $createShortLink): JsonResponse
    {
        Gate::forUser($request->user())->authorize('create', ShortLink::class);

        $shortLink = $createShortLink->execute(new CreateShortLinkData(
            user: $request->user(),
            originalUrl: $request->originalUrl(),
        ))->loadCount('clicks');

        return ShortLinkResource::make($shortLink)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified short link.
     */
    public function show(Request $request, ShortLink $shortLink): ShortLinkResource
    {
        Gate::forUser($request->user())->authorize('view', $shortLink);

        return ShortLinkResource::make($shortLink->loadCount('clicks'));
    }

    /**
     * Display paginated click statistics for the specified short link.
     */
    public function clicks(Request $request, ShortLink $shortLink): AnonymousResourceCollection
    {
        Gate::forUser($request->user())->authorize('view', $shortLink);

        $clicks = $shortLink->clicks()
            ->latest('clicked_at')
            ->paginate((int) config('short_links.clicks.per_page', 50));

        return ShortLinkClickResource::collection($clicks);
    }

    /**
     * Remove the specified short link.
     */
    public function destroy(Request $request, ShortLink $shortLink, DeleteShortLinkAction $deleteShortLink): Response
    {
        Gate::forUser($request->user())->authorize('delete', $shortLink);

        $deleteShortLink->execute($shortLink);

        return response()->noContent();
    }
}
