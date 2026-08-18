<?php

namespace App\Filament\Resources\NewsletterCampaigns\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NewsletterCampaignsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('subject')->label('Objet')
                    ->searchable(),
                TextColumn::make('sent_at')->label('Envoyée le')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Brouillon')
                    ->sortable(),
                TextColumn::make('recipients_count')->label('Destinataires')
                    ->numeric(),
                TextColumn::make('created_at')->label('Créée le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
