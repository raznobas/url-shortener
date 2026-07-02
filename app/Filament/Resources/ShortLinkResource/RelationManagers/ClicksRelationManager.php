<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShortLinkResource\RelationManagers;

use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ClicksRelationManager extends RelationManager
{
    protected static string $relationship = 'clicks';

    protected static ?string $title = 'Переходы';

    /**
     * Clicks are read-only in the cabinet.
     */
    public function form(Form $form): Form
    {
        return $form->schema([]);
    }

    /**
     * Build the clicks table.
     */
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('ip_address')
            ->columns([
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP'),
                Tables\Columns\TextColumn::make('user_agent')
                    ->label('User-Agent')
                    ->limit(80)
                    ->wrap(),
                Tables\Columns\TextColumn::make('referer')
                    ->label('Источник')
                    ->limit(80)
                    ->wrap(),
                Tables\Columns\TextColumn::make('clicked_at')
                    ->label('Дата перехода')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('clicked_at', 'desc');
    }
}
