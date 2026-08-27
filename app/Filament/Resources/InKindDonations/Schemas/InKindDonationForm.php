<?php

namespace App\Filament\Resources\InKindDonations\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InKindDonationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('donor_name')
                    ->label('Nom du donateur')
                    ->maxLength(255),
                TextInput::make('description')
                    ->label('Description')
                    ->required()
                    ->maxLength(255),
                TextInput::make('quantity')
                    ->label('Quantité')
                    ->maxLength(255),
                DatePicker::make('received_at')
                    ->label('Date de réception')
                    ->required(),
                Select::make('center_id')
                    ->label('Orphelinat / foyer bénéficiaire')
                    ->relationship('center', 'name')
                    ->preload()
                    ->searchable(),
            ]);
    }
}
