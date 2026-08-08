<?php

namespace App\Filament\Resources\ReferralCredits\Pages;

use App\Filament\Resources\ReferralCredits\ReferralCreditResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReferralCredits extends ListRecords
{
    protected static string $resource = ReferralCreditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
