<?php

namespace App\Filament\Resources\DonationPledges\Schemas;

use App\Enums\DonationPledgeStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DonationPledgeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('donor_name')->label('Donateur')->disabled(),
            TextInput::make('donor_email')->label('Email')->disabled(),
            TextInput::make('amount')->label('Montant')->disabled(),
            TextInput::make('currency')->label('Devise')->disabled(),
            Select::make('status')
                ->label('Statut')
                ->options(collect(DonationPledgeStatus::cases())->mapWithKeys(
                    fn (DonationPledgeStatus $s) => [$s->value => $s->label()]
                ))
                ->required(),
        ]);
    }
}
