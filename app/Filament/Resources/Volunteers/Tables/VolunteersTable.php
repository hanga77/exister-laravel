<?php

namespace App\Filament\Resources\Volunteers\Tables;

use App\Enums\VolunteerStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VolunteersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')->label('Nom complet')
                    ->searchable(),
                TextColumn::make('email')->label('Email')
                    ->searchable(),
                TextColumn::make('phone')->label('Téléphone')
                    ->searchable(),
                TextColumn::make('country')->label('Pays')
                    ->searchable(),
                TextColumn::make('city')->label('Ville')
                    ->searchable(),
                TextColumn::make('status')->label('Statut')
                    ->formatStateUsing(fn (VolunteerStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (VolunteerStatus $state) => match ($state) {
                        VolunteerStatus::Approved => 'success',
                        VolunteerStatus::Pending => 'warning',
                        VolunteerStatus::Rejected => 'danger',
                    }),
                TextColumn::make('member_code')->label('Code membre')
                    ->searchable(),
                TextColumn::make('user.name')->label('Utilisateur')
                    ->searchable(),
                TextColumn::make('created_at')->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->label('Modifié le')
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
