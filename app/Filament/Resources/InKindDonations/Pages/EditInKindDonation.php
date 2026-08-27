<?php

namespace App\Filament\Resources\InKindDonations\Pages;

use App\Filament\Resources\InKindDonations\InKindDonationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInKindDonation extends EditRecord
{
    protected static string $resource = InKindDonationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
