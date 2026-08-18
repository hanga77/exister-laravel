<?php

namespace App\Filament\Resources\NewsletterCampaigns\Tables;

use App\Jobs\SendNewsletterCampaignJob;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use Filament\Actions\Action;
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
                Action::make('send')
                    ->label('Envoyer')
                    ->visible(fn (NewsletterCampaign $record) => is_null($record->sent_at))
                    ->requiresConfirmation()
                    ->modalDescription(fn () => 'Envoyer cette campagne à '.NewsletterSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->count().' abonné(s) confirmé(s) ?')
                    ->action(fn (NewsletterCampaign $record) => SendNewsletterCampaignJob::dispatch($record)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
