<?php

namespace App\Filament\Resources\InKindDonations;

use App\Filament\Resources\InKindDonations\Pages\CreateInKindDonation;
use App\Filament\Resources\InKindDonations\Pages\EditInKindDonation;
use App\Filament\Resources\InKindDonations\Pages\ListInKindDonations;
use App\Filament\Resources\InKindDonations\Schemas\InKindDonationForm;
use App\Filament\Resources\InKindDonations\Tables\InKindDonationsTable;
use App\Models\InKindDonation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class InKindDonationResource extends Resource
{
    protected static ?string $model = InKindDonation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|\UnitEnum|null $navigationGroup = 'Engagement';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'Don en nature';

    protected static ?string $pluralModelLabel = 'Dons en nature';

    public static function form(Schema $schema): Schema
    {
        return InKindDonationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InKindDonationsTable::configure($table);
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
            'index' => ListInKindDonations::route('/'),
            'create' => CreateInKindDonation::route('/create'),
            'edit' => EditInKindDonation::route('/{record}/edit'),
        ];
    }
}
