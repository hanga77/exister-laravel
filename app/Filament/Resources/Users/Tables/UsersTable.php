<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\MembershipStatus;
use App\Enums\UserRole;
use App\Models\Membership;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nom')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('role')
                    ->label('Rôle')
                    ->formatStateUsing(fn (UserRole $state) => $state->label())
                    ->badge(),
                TextColumn::make('referral_code')
                    ->label('Code parrainage'),
                TextColumn::make('membership_status')
                    ->label('Adhésion')
                    ->state(function ($record) {
                        $membership = Membership::where('user_id', $record->id)
                            ->where('status', MembershipStatus::Active)
                            ->orderByDesc('expires_at')
                            ->first();

                        return $membership ? $membership->status->label() : 'Aucune';
                    })
                    ->badge()
                    ->color(fn (string $state) => $state === 'Aucune' ? 'gray' : 'success'),
                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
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
