<?php

namespace App\Filament\Resources\Donations\Schemas;

use App\Enums\DonationChannel;
use App\Enums\DonationStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DonationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('reference')
                    ->required(),
                TextInput::make('donor_name'),
                TextInput::make('donor_email')
                    ->email(),
                TextInput::make('donor_phone')
                    ->tel(),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                TextInput::make('currency')
                    ->required()
                    ->default('XAF'),
                Select::make('channel')
                    ->options(DonationChannel::class)
                    ->required(),
                Select::make('status')
                    ->options(DonationStatus::class)
                    ->default('pending')
                    ->required(),
                Select::make('project_id')
                    ->relationship('project', 'title'),
                DateTimePicker::make('paid_at'),
                TextInput::make('payload'),
            ]);
    }
}
