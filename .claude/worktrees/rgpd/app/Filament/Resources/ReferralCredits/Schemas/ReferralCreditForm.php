<?php

namespace App\Filament\Resources\ReferralCredits\Schemas;

use App\Enums\ReferralCreditStatus;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ReferralCreditForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('referrer.name')->label('Parrain')->disabled(),
            TextInput::make('referredUser.name')->label('Filleul')->disabled(),
            TextInput::make('amount')->label('Montant')->disabled(),
            TextInput::make('status')->label('Statut')
                ->formatStateUsing(fn (ReferralCreditStatus $state) => $state->label())
                ->disabled(),
        ]);
    }
}
