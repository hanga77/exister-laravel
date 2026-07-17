<?php

namespace App\Support;

use App\Enums\DonationStatus;
use App\Enums\ProjectStatus;
use App\Enums\VolunteerStatus;
use App\Models\Center;
use App\Models\Donation;
use App\Models\Project;
use App\Models\Volunteer;

final class OrganizationStats
{
    /**
     * @return array{funds_raised: float, ongoing_projects: int, centers: int, residents: int, approved_volunteers: int}
     */
    public static function compute(): array
    {
        $fondsCollectes = bcadd(
            (string) Donation::query()->where('status', DonationStatus::Successful)->sum('amount'),
            '0',
            2
        );

        return [
            'funds_raised' => (float) $fondsCollectes,
            'ongoing_projects' => Project::query()->where('status', ProjectStatus::Ongoing)->count(),
            'centers' => Center::query()->count(),
            'residents' => (int) Center::query()->sum('residents_count'),
            'approved_volunteers' => Volunteer::query()->where('status', VolunteerStatus::Approved)->count(),
        ];
    }
}
