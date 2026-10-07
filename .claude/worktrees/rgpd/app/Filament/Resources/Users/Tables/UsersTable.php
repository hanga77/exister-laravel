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

                        if (! $membership) {
                            return 'Aucune';
                        }

                        // Aucune tâche planifiée ne fait passer le statut à Expired
                        // automatiquement (voir resources/views/member/dashboard.blade.php,
                        // qui applique la même logique) : on compare toujours expires_at à
                        // aujourd'hui plutôt que de faire confiance au seul statut stocké.
                        return $membership->expires_at->greaterThanOrEqualTo(today())
                            ? $membership->status->label()
                            : MembershipStatus::Expired->label();
                    })
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'Aucune', 'Expirée' => 'gray',
                        default => 'success',
                    }),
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
