<?php

namespace App\Filament\Resources\DonationPledges\Pages;

use App\Filament\Resources\DonationPledges\DonationPledgeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDonationPledge extends EditRecord
{
    protected static string $resource = DonationPledgeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
