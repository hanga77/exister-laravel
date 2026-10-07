<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                SpatieMediaLibraryFileUpload::make('photo')
                    ->label('Photo')
                    ->collection('photo')
                    ->image()
                    ->imageEditor(),
                TextInput::make('author_name')
                    ->label('Nom de l\'auteur')
                    ->required(),
                TextInput::make('author_role')
                    ->label('Fonction / rôle'),
                Textarea::make('quote')
                    ->label('Témoignage')
                    ->required()
                    ->columnSpanFull(),
                Toggle::make('is_published')
                    ->label('Publié')
                    ->required(),
            ]);
    }
}
