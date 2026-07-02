<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShortLinkResource\Pages;

use App\Actions\ShortLinks\CreateShortLinkAction;
use App\DTO\ShortLinks\CreateShortLinkData;
use App\Filament\Resources\ShortLinkResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateShortLink extends CreateRecord
{
    protected static string $resource = ShortLinkResource::class;

    /**
     * Create the record through the application action.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return app(CreateShortLinkAction::class)->execute(new CreateShortLinkData(
            user: $user,
            originalUrl: trim((string) $data['original_url']),
        ));
    }
}
