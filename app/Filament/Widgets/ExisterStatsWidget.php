<?php

namespace App\Filament\Widgets;

use App\Enums\DonationStatus;
use App\Enums\ProjectStatus;
use App\Enums\VolunteerStatus;
use App\Models\Center;
use App\Models\Donation;
use App\Models\Project;
use App\Models\Volunteer;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ExisterStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $fondsCollectes = bcadd(
            (string) Donation::query()->where('status', DonationStatus::Successful)->sum('amount'),
            '0',
            2
        );

        return [
            Stat::make('Fonds collectés', number_format((float) $fondsCollectes, 0, ',', ' ').' XAF')
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('Projets en cours', Project::query()->where('status', ProjectStatus::Ongoing)->count())
                ->icon(Heroicon::OutlinedBriefcase)
                ->color('primary'),
            Stat::make('Orphelinats accompagnés', Center::query()->count())
                ->icon(Heroicon::OutlinedHome)
                ->color('warning'),
            Stat::make('Résidents accompagnés', (int) Center::query()->sum('residents_count'))
                ->icon(Heroicon::OutlinedUserGroup)
                ->color('info'),
            Stat::make('Bénévoles actifs', Volunteer::query()->where('status', VolunteerStatus::Approved)->count())
                ->icon(Heroicon::OutlinedHandRaised)
                ->color('success'),
        ];
    }
}
