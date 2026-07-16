<?php

namespace App\Filament\Resources\Centers\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CenterForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Nom')->required()->maxLength(255),
                TextInput::make('city')->label('Ville')->maxLength(255),
                TextInput::make('residents_count')->label('Effectif (nombre de résidents)')->numeric()->minValue(0),
                Select::make('projects')
                    ->label('Projets menés sur ce centre')
                    ->relationship(titleAttribute: 'title')
                    ->multiple()
                    ->preload()
                    ->searchable(),
                RichEditor::make('description')->label('Description')->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('gallery')
                    ->label('Galerie photos')
                    ->collection('gallery')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->columnSpanFull(),
            ]);
    }
}
