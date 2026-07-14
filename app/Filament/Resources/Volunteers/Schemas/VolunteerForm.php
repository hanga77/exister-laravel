<?php

namespace App\Filament\Resources\Volunteers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class VolunteerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('full_name')->label('Nom complet')
                    ->required(),
                TextInput::make('email')->label('Email')
                    ->email()
                    ->required(),
                TextInput::make('phone')->label('Téléphone')
                    ->tel(),
                TextInput::make('country')->label('Pays'),
                TextInput::make('city')->label('Ville'),
                Textarea::make('motivation')->label('Motivation')
                    ->columnSpanFull(),
                Select::make('status')->label('Statut')
                    ->options([
                        'pending' => 'En attente',
                        'approved' => 'Approuvé',
                        'rejected' => 'Refusé',
                    ])
                    ->default('pending')
                    ->required(),
                TextInput::make('member_code')->label('Code membre'),
                Select::make('user_id')->label('Utilisateur')
                    ->relationship('user', 'name'),
            ]);
    }
}
