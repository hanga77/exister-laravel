<?php

namespace App\Filament\Resources\DonorGalleryImages\Schemas;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DonorGalleryImageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('caption')->label('Légende')->maxLength(255),
                Toggle::make('is_published')->label('Publié'),
                SpatieMediaLibraryFileUpload::make('image')
                    ->label('Photo')
                    ->collection('image')
                    ->image()
                    ->required()
                    ->imageEditor(),
            ]);
    }
}
