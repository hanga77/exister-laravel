<?php

namespace App\Filament\Resources\ReferralCredits\Pages;

use App\Filament\Resources\ReferralCredits\ReferralCreditResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditReferralCredit extends EditRecord
{
    protected static string $resource = ReferralCreditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
