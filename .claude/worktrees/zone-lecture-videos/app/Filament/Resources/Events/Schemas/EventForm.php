<?php

namespace App\Filament\Resources\Events\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                SpatieMediaLibraryFileUpload::make('featured')
                    ->label('Image mise en avant')
                    ->collection('featured')
                    ->image()
                    ->imageEditor(),
                TextInput::make('title')
                    ->label('Titre')
                    ->required(),
                Textarea::make('description')
                    ->label('Description')
                    ->columnSpanFull(),
                TextInput::make('location')
                    ->label('Lieu'),
                DateTimePicker::make('starts_at')
                    ->label('Début')
                    ->required(),
                DateTimePicker::make('ends_at')
                    ->label('Fin'),
                Select::make('project_id')
                    ->label('Projet lié')
                    ->relationship('project', 'title'),
            ]);
    }
}
