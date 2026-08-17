<?php

namespace App\Filament\Resources\Volunteers\Pages;

use App\Actions\NotifyVolunteerStatusChange;
use App\Filament\Resources\Volunteers\VolunteerResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVolunteer extends EditRecord
{
    protected static string $resource = VolunteerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        if ($this->record->wasChanged('status')) {
            app(NotifyVolunteerStatusChange::class)->handle($this->record);
        }
    }
}
