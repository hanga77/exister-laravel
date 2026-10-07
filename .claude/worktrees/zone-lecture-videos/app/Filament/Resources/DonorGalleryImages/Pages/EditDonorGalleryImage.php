<?php

namespace App\Filament\Resources\DonorGalleryImages\Pages;

use App\Filament\Resources\DonorGalleryImages\DonorGalleryImageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDonorGalleryImage extends EditRecord
{
    protected static string $resource = DonorGalleryImageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
