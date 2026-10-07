<?php

namespace App\Filament\Resources\TeamMembers\Schemas;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TeamMemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Nom')->required()->maxLength(255),
                TextInput::make('role_title')->label('Fonction')->maxLength(255),
                Textarea::make('bio')->label('Biographie')->columnSpanFull(),
                Toggle::make('is_leadership')->label('Membre dirigeant / responsable'),
                Toggle::make('is_published')->label('Publié'),
                SpatieMediaLibraryFileUpload::make('photo')
                    ->label('Photo')
                    ->collection('photo')
                    ->image()
                    ->imageEditor(),
            ]);
    }
}
