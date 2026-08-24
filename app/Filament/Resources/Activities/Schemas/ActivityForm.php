<?php

namespace App\Filament\Resources\Activities\Schemas;

use App\Enums\ActivityStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ActivityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('center_id')
                    ->label('Orphelinat / foyer')
                    ->relationship('center', 'name')
                    ->preload()
                    ->searchable()
                    ->required(),
                TextInput::make('title')
                    ->label('Titre')
                    ->required()
                    ->maxLength(255),
                Select::make('status')
                    ->label('Statut')
                    ->options(collect(ActivityStatus::cases())->mapWithKeys(
                        fn (ActivityStatus $s) => [$s->value => $s->label()]
                    ))
                    ->default(ActivityStatus::Planned->value)
                    ->required(),
                DatePicker::make('date')
                    ->label('Date'),
                Textarea::make('description')
                    ->label('Description')
                    ->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('gallery')
                    ->label('Photos')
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
