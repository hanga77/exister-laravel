<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\ProjectStatus;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Titre')->required()->maxLength(255),
            TextInput::make('subtitle')->label('Sous-titre')->maxLength(255),
            Select::make('status')->label('Statut')
                ->options(collect(ProjectStatus::cases())->mapWithKeys(
                    fn (ProjectStatus $s) => [$s->value => $s->label()]
                ))
                ->required(),
            TextInput::make('goal_amount')->label('Objectif (XCFA)')->numeric()->minValue(0),
            Toggle::make('is_published')->label('Publié'),
            Select::make('centers')
                ->label('Orphelinats / foyers concernés')
                ->relationship(titleAttribute: 'name')
                ->multiple()
                ->preload()
                ->searchable()
                ->required()
                ->helperText('Un projet doit être associé à au moins un orphelinat.'),
            RichEditor::make('description')->label('Description')->columnSpanFull(),
            SpatieMediaLibraryFileUpload::make('featured')
                ->label('Image phare')
                ->collection('featured')
                ->image()
                ->imageEditor(),
            SpatieMediaLibraryFileUpload::make('gallery')
                ->label('Images secondaires')
                ->collection('gallery')
                ->image()
                ->multiple()
                ->reorderable(),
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
