<?php

namespace App\Filament\Resources\DonationPledges\Tables;

use App\Enums\DonationChannel;
use App\Enums\DonationPledgeStatus;
use App\Models\DonationPledge;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DonationPledgesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('donor_name')->label('Donateur')->searchable(),
                TextColumn::make('amount')->label('Montant')->numeric(),
                TextColumn::make('currency')->label('Devise'),
                TextColumn::make('channel')->label('Canal')
                    ->formatStateUsing(fn (DonationChannel $state) => $state->label()),
                TextColumn::make('status')->label('Statut')
                    ->formatStateUsing(fn (DonationPledgeStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (DonationPledgeStatus $state) => match ($state) {
                        DonationPledgeStatus::Active => 'success',
                        DonationPledgeStatus::Cancelled => 'gray',
                    }),
                TextColumn::make('project.title')->label('Projet'),
                TextColumn::make('next_reminder_at')->label('Prochain rappel')->date('d/m/Y'),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('Annuler')
                    ->visible(fn (DonationPledge $record) => $record->status === DonationPledgeStatus::Active)
                    ->requiresConfirmation()
                    ->action(fn (DonationPledge $record) => $record->update(['status' => DonationPledgeStatus::Cancelled])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
