<?php

namespace App\Filament\Resources\DonationPledges\Pages;

use App\Filament\Resources\DonationPledges\DonationPledgeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDonationPledges extends ListRecords
{
    protected static string $resource = DonationPledgeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
