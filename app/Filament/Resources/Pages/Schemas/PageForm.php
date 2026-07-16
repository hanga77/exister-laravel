<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Titre')
                    ->required(),
                SpatieMediaLibraryFileUpload::make('hero')
                    ->label('Image de couverture')
                    ->collection('hero')
                    ->image()
                    ->imageEditor(),
                RichEditor::make('body')
                    ->label('Contenu')
                    ->columnSpanFull(),
            ]);
    }
}
