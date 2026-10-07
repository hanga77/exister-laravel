<?php

namespace App\Filament\Resources\DonationPledges;

use App\Filament\Resources\DonationPledges\Pages\CreateDonationPledge;
use App\Filament\Resources\DonationPledges\Pages\EditDonationPledge;
use App\Filament\Resources\DonationPledges\Pages\ListDonationPledges;
use App\Filament\Resources\DonationPledges\Schemas\DonationPledgeForm;
use App\Filament\Resources\DonationPledges\Tables\DonationPledgesTable;
use App\Models\DonationPledge;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DonationPledgeResource extends Resource
{
    protected static ?string $model = DonationPledge::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Engagement';

    protected static ?int $navigationSort = 15;

    protected static ?string $modelLabel = 'Engagement de don';

    protected static ?string $pluralModelLabel = 'Engagements de dons';

    public static function form(Schema $schema): Schema
    {
        return DonationPledgeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DonationPledgesTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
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
            'index' => ListDonationPledges::route('/'),
            'create' => CreateDonationPledge::route('/create'),
            'edit' => EditDonationPledge::route('/{record}/edit'),
        ];
    }
}
