<?php

namespace App\Filament\Widgets;

use App\Support\OrganizationStats;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ExisterStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $stats = OrganizationStats::compute();

        return [
            Stat::make('Fonds collectés', number_format((float) $stats['funds_raised'], 0, ',', ' ').' XAF')
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('Projets en cours', $stats['ongoing_projects'])
                ->icon(Heroicon::OutlinedBriefcase)
                ->color('primary'),
            Stat::make('Orphelinats accompagnés', $stats['centers'])
                ->icon(Heroicon::OutlinedHome)
                ->color('warning'),
            Stat::make('Résidents accompagnés', $stats['residents'])
                ->icon(Heroicon::OutlinedUserGroup)
                ->color('info'),
            Stat::make('Bénévoles actifs', $stats['approved_volunteers'])
                ->icon(Heroicon::OutlinedHandRaised)
                ->color('success'),
        ];
    }
}
