<?php

namespace App\Filament\Resources\DonorGalleryImages\Pages;

use App\Filament\Resources\DonorGalleryImages\DonorGalleryImageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDonorGalleryImages extends ListRecords
{
    protected static string $resource = DonorGalleryImageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
