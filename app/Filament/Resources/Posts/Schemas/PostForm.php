<?php

namespace App\Filament\Resources\Posts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PostForm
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
                SpatieMediaLibraryFileUpload::make('gallery')
                    ->label('Photos supplémentaires')
                    ->collection('gallery')
                    ->image()
                    ->multiple()
                    ->reorderable(),
                TextInput::make('title')
                    ->label('Titre')
                    ->required(),
                Textarea::make('excerpt')
                    ->label('Extrait')
                    ->columnSpanFull(),
                RichEditor::make('body')
                    ->label('Contenu')
                    ->columnSpanFull(),
                Select::make('type')
                    ->label('Type')
                    ->options(['news' => 'Actualité', 'announcement' => 'Annonce'])
                    ->required(),
                Toggle::make('is_pinned')
                    ->label('Épinglé')
                    ->required(),
                DateTimePicker::make('published_at')
                    ->label('Publié le'),
                Select::make('user_id')
                    ->label('Auteur')
                    ->relationship('author', 'name'),
            ]);
    }
}
