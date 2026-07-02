<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\ShortLinkResource\Pages;
use App\Filament\Resources\ShortLinkResource\RelationManagers\ClicksRelationManager;
use App\Models\ShortLink;
use App\Rules\ShortLinks\ValidOriginalUrl;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShortLinkResource extends Resource
{
    protected static ?string $model = ShortLink::class;

    protected static ?string $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationLabel = 'Короткие ссылки';

    protected static ?string $modelLabel = 'короткая ссылка';

    protected static ?string $pluralModelLabel = 'короткие ссылки';

    /**
     * Build the form schema.
     */
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('original_url')
                    ->label('Оригинальный URL')
                    ->required()
                    ->url()
                    ->maxLength(2048)
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : trim($state))
                    ->rules([
                        'starts_with:http://,https://',
                        new ValidOriginalUrl(config('app.url')),
                    ]),
            ]);
    }

    /**
     * Build the table schema.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('original_url')
                    ->label('Оригинальный URL')
                    ->searchable()
                    ->limit(60)
                    ->wrap(),
                Tables\Columns\TextColumn::make('code')
                    ->label('Код')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('short_url')
                    ->label('Короткий URL')
                    ->copyable()
                    ->state(fn (ShortLink $record): string => $record->short_url),
                Tables\Columns\TextColumn::make('clicks_count')
                    ->label('Переходы')
                    ->counts('clicks')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создана')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Просмотр'),
                Tables\Actions\DeleteAction::make()
                    ->label('Удалить'),
            ]);
    }

    /**
     * Limit records to the authenticated user's links.
     *
     * @return Builder<ShortLink>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->withClicksCount();
        $user = auth()->user();

        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->ownedBy($user);
    }

    /**
     * Get relation managers.
     *
     * @return array<int, class-string>
     */
    public static function getRelations(): array
    {
        return [
            ClicksRelationManager::class,
        ];
    }

    /**
     * Get resource pages.
     *
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShortLinks::route('/'),
            'create' => Pages\CreateShortLink::route('/create'),
            'view' => Pages\ViewShortLink::route('/{record}'),
        ];
    }
}
