<?php

namespace App\Filament\Resources\ContactMessages\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ContactMessageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Nom')
                    ->required(),
                TextInput::make('email')->label('Email')
                    ->email()
                    ->required(),
                TextInput::make('phone')->label('Téléphone')
                    ->tel(),
                TextInput::make('subject')->label('Sujet')
                    ->required()
                    ->default('contact'),
                Textarea::make('message')->label('Message')
                    ->required()
                    ->columnSpanFull(),
                DateTimePicker::make('read_at')->label('Lu le'),
            ]);
    }
}
