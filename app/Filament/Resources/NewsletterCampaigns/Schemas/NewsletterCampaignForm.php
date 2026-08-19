<?php

namespace App\Filament\Resources\NewsletterCampaigns\Schemas;

use App\Models\NewsletterCampaign;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class NewsletterCampaignForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('subject')->label('Objet')
                    ->required()
                    ->disabled(fn (?NewsletterCampaign $record) => $record?->isSent() ?? false),
                RichEditor::make('body')->label('Contenu')
                    ->required()
                    ->columnSpanFull()
                    ->disabled(fn (?NewsletterCampaign $record) => $record?->isSent() ?? false),
            ]);
    }
}
