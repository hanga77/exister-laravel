<?php

namespace App\Filament\Resources\ReferralCredits\Tables;

use App\Enums\ReferralCreditStatus;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReferralCreditsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('referrer.name')->label('Parrain')->searchable(),
                TextColumn::make('referredUser.name')->label('Filleul')->searchable(),
                TextColumn::make('amount')->label('Montant')->numeric(),
                TextColumn::make('status')->label('Statut')
                    ->formatStateUsing(fn (ReferralCreditStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (ReferralCreditStatus $state) => match ($state) {
                        ReferralCreditStatus::Available => 'success',
                        ReferralCreditStatus::Consumed => 'gray',
                    }),
                TextColumn::make('membership_id')->label('Adhésion couverte'),
                TextColumn::make('created_at')->label('Créé le')->date('d/m/Y'),
            ]);
    }
}
