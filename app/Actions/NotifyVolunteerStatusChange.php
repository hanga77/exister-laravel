<?php

namespace App\Actions;

use App\Enums\VolunteerStatus;
use App\Mail\VolunteerApproved;
use App\Mail\VolunteerRejected;
use App\Models\Volunteer;
use Illuminate\Support\Facades\Mail;

class NotifyVolunteerStatusChange
{
    public function handle(Volunteer $volunteer): void
    {
        match ($volunteer->status) {
            VolunteerStatus::Approved => Mail::to($volunteer->email)->send(new VolunteerApproved($volunteer)),
            VolunteerStatus::Rejected => Mail::to($volunteer->email)->send(new VolunteerRejected($volunteer)),
            default => null,
        };
    }
}
