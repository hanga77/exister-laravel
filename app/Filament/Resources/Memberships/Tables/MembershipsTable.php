<?php

namespace App\Filament\Resources\Memberships\Tables;

use App\Enums\DonationChannel;
use App\Enums\MembershipStatus;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MembershipsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Membre')->searchable(),
                TextColumn::make('amount')->label('Montant')->numeric(),
                TextColumn::make('currency')->label('Devise'),
                TextColumn::make('channel')->label('Canal')
                    ->formatStateUsing(fn (?DonationChannel $state) => $state?->label()),
                TextColumn::make('status')->label('Statut')
                    ->formatStateUsing(fn (MembershipStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (MembershipStatus $state) => match ($state) {
                        MembershipStatus::Active => 'success',
                        MembershipStatus::Pending => 'warning',
                        MembershipStatus::Expired => 'gray',
                    }),
                TextColumn::make('started_at')->label('Début')->date('d/m/Y'),
                TextColumn::make('expires_at')->label('Expire le')->date('d/m/Y'),
            ]);
    }
}
