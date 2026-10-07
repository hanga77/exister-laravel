<?php

namespace App\Filament\Resources\Donations\Tables;

use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DonationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->label('Référence')->searchable(),
                TextColumn::make('donor_name')->label('Donateur')->searchable(),
                TextColumn::make('amount')->label('Montant')->numeric()->sortable(),
                TextColumn::make('currency')->label('Devise'),
                TextColumn::make('channel')->label('Canal')
                    ->formatStateUsing(fn (DonationChannel $state) => $state->label()),
                TextColumn::make('status')->label('Statut')
                    ->formatStateUsing(fn (DonationStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (DonationStatus $state) => match ($state) {
                        DonationStatus::Successful => 'success',
                        DonationStatus::Pending => 'warning',
                        DonationStatus::Failed => 'danger',
                    }),
                TextColumn::make('project.title')->label('Projet'),
                TextColumn::make('paid_at')->label('Payé le')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options([
                    'pending' => 'En attente',
                    'successful' => 'Réussi',
                    'failed' => 'Échoué',
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
