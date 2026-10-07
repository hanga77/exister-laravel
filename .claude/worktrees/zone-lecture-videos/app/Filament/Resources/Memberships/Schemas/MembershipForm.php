<?php

namespace App\Filament\Resources\Memberships\Schemas;

use App\Enums\DonationChannel;
use App\Enums\MembershipStatus;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MembershipForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('user.name')->label('Membre')->disabled(),
            TextInput::make('amount')->label('Montant')->disabled(),
            TextInput::make('currency')->label('Devise')->disabled(),
            TextInput::make('channel')->label('Canal')
                ->formatStateUsing(fn (?DonationChannel $state) => $state?->label())
                ->disabled(),
            TextInput::make('status')->label('Statut')
                ->formatStateUsing(fn (MembershipStatus $state) => $state->label())
                ->disabled(),
        ]);
    }
}
