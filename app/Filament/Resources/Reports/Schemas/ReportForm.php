<?php

namespace App\Filament\Resources\Reports\Schemas;

use App\Models\Report;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Titre')
                    ->required()
                    ->maxLength(255),
                TextInput::make('period')
                    ->label('Période')
                    ->placeholder('2022–2025')
                    ->maxLength(50),
                Textarea::make('summary')
                    ->label('Résumé')
                    ->rows(3)
                    ->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('document')
                    ->label('Fichier PDF')
                    ->collection('document')
                    ->required()
                    ->preserveFilenames()
                    ->acceptedFileTypes(['application/pdf'])
                    ->maxSize(Report::MAX_SIZE_KB)
                    ->helperText('PDF uniquement, 20 Mo maximum. Les visiteurs le lisent sur le site. Pour un PowerPoint ou un Word : Fichier → Enregistrer sous → PDF.')
                    ->columnSpanFull(),
                Toggle::make('is_published')
                    ->label('Publié')
                    ->default(true),
            ]);
    }
}
