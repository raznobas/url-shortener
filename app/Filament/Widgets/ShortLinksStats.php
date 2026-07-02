<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\ShortLink;
use App\Models\ShortLinkClick;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class ShortLinksStats extends BaseWidget
{
    /**
     * Get dashboard statistics for the current user.
     *
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $user = auth()->user();

        if ($user === null) {
            return [];
        }

        return [
            Stat::make('Короткие ссылки', (string) ShortLink::query()
                ->ownedBy($user)
                ->count()),
            Stat::make('Всего переходов', (string) ShortLinkClick::query()
                ->whereHas('shortLink', fn (Builder $query): Builder => $query->ownedBy($user))
                ->count()),
            Stat::make('Переходы за 24 часа', (string) ShortLinkClick::query()
                ->whereHas('shortLink', fn (Builder $query): Builder => $query->ownedBy($user))
                ->where('clicked_at', '>=', now()->subDay())
                ->count()),
        ];
    }
}
