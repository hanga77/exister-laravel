<?php

namespace App\Filament\Resources\Reports\Schemas;

use App\Models\Report;
use Closure;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;

class ReportForm
{
    public static function configure(Schema $schema): Schema
    {
        $extensions = implode(', ', Report::EXTENSIONS);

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
                    ->label('Fichier')
                    ->collection('document')
                    ->required()
                    ->downloadable()
                    ->preserveFilenames()
                    ->maxSize(Report::MAX_SIZE_KB)
                    // Validation par extension (voir Report::EXTENSIONS) plutôt que par type MIME.
                    ->rules([
                        fn (): Closure => function (string $attribute, mixed $value, Closure $fail) {
                            if ($value instanceof UploadedFile
                                && ! in_array(strtolower($value->getClientOriginalExtension()), Report::EXTENSIONS, true)) {
                                $fail('Format non accepté.');
                            }
                        },
                    ])
                    ->helperText("Formats acceptés : {$extensions}. 20 Mo maximum.")
                    ->columnSpanFull(),
                Toggle::make('is_published')
                    ->label('Publié')
                    ->default(true),
            ]);
    }
}
