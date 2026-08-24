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
                TextInput::make('manager_name')->label('Nom du responsable')->maxLength(255),
                Select::make('projects')
                    ->label('Projets menés sur ce centre')
                    ->relationship(titleAttribute: 'title')
                    ->multiple()
                    ->preload()
                    ->searchable(),
                RichEditor::make('description')->label('Description')->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('manager_photo')
                    ->label('Photo du responsable')
                    ->collection('manager_photo')
                    ->image()
                    ->imageEditor(),
                SpatieMediaLibraryFileUpload::make('gallery')
                    ->label('Galerie photos du lieu')
                    ->collection('gallery')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->columnSpanFull(),
                TextInput::make('video_url')
                    ->label('Lien vidéo (YouTube/Vimeo)')
                    ->url(),
                SpatieMediaLibraryFileUpload::make('video')
                    ->label('Vidéo (fichier)')
                    ->collection('video')
                    ->acceptedFileTypes(['video/mp4', 'video/quicktime']),
            ]);
    }
}
