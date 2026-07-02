<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\ShortLinks\CreateShortLinkAction;
use App\Actions\ShortLinks\DeleteShortLinkAction;
use App\DTO\ShortLinks\CreateShortLinkData;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShortLinks\StoreShortLinkRequest;
use App\Models\ShortLink;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    /**
     * Display the user's short links dashboard.
     */
    public function index(Request $request): View
    {
        $shortLinks = ShortLink::query()
            ->ownedBy($request->user())
            ->withClicksCount()
            ->latest()
            ->paginate(10);

        return view('dashboard', [
            'shortLinks' => $shortLinks,
        ]);
    }

    /**
     * Create a short link from the Breeze dashboard.
     */
    public function store(StoreShortLinkRequest $request, CreateShortLinkAction $createShortLink): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('create', ShortLink::class);

        $createShortLink->execute(new CreateShortLinkData(
            user: $request->user(),
            originalUrl: $request->originalUrl(),
        ));

        return redirect()
            ->route('dashboard')
            ->with('status', 'Короткая ссылка создана.');
    }

    /**
     * Delete a short link from the Breeze dashboard.
     */
    public function destroy(Request $request, ShortLink $shortLink, DeleteShortLinkAction $deleteShortLink): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('delete', $shortLink);

        $deleteShortLink->execute($shortLink);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Короткая ссылка удалена.');
    }
}
