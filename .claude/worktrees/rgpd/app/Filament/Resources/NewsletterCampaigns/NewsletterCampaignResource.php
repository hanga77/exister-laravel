<?php

namespace App\Filament\Resources\NewsletterCampaigns;

use App\Enums\UserRole;
use App\Filament\Resources\NewsletterCampaigns\Pages\CreateNewsletterCampaign;
use App\Filament\Resources\NewsletterCampaigns\Pages\EditNewsletterCampaign;
use App\Filament\Resources\NewsletterCampaigns\Pages\ListNewsletterCampaigns;
use App\Filament\Resources\NewsletterCampaigns\Schemas\NewsletterCampaignForm;
use App\Filament\Resources\NewsletterCampaigns\Tables\NewsletterCampaignsTable;
use App\Models\NewsletterCampaign;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class NewsletterCampaignResource extends Resource
{
    protected static ?string $model = NewsletterCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|\UnitEnum|null $navigationGroup = 'Engagement';

    protected static ?int $navigationSort = 35;

    protected static ?string $modelLabel = 'Campagne newsletter';

    protected static ?string $pluralModelLabel = 'Campagnes newsletter';

    public static function canViewAny(): bool
    {
        return static::isCurrentUserAdmin();
    }

    public static function canCreate(): bool
    {
        return static::isCurrentUserAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return static::isCurrentUserAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return static::isCurrentUserAdmin();
    }

    protected static function isCurrentUserAdmin(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user?->role === UserRole::Admin;
    }

    public static function form(Schema $schema): Schema
    {
        return NewsletterCampaignForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NewsletterCampaignsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsletterCampaigns::route('/'),
            'create' => CreateNewsletterCampaign::route('/create'),
            'edit' => EditNewsletterCampaign::route('/{record}/edit'),
        ];
    }
}
