<?php

namespace App\Filament\Resources\NewsletterSubscribers\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class NewsletterSubscriberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('email')->label('Email')
                    ->email()
                    ->required(),
                DateTimePicker::make('confirmed_at')->label('Confirmé le'),
                DateTimePicker::make('unsubscribed_at')->label('Désabonné le'),
            ]);
    }
}
