<?php

namespace App\Filament\Resources\ReferralCredits;

use App\Filament\Resources\ReferralCredits\Pages\CreateReferralCredit;
use App\Filament\Resources\ReferralCredits\Pages\EditReferralCredit;
use App\Filament\Resources\ReferralCredits\Pages\ListReferralCredits;
use App\Filament\Resources\ReferralCredits\Schemas\ReferralCreditForm;
use App\Filament\Resources\ReferralCredits\Tables\ReferralCreditsTable;
use App\Models\ReferralCredit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ReferralCreditResource extends Resource
{
    protected static ?string $model = ReferralCredit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|\UnitEnum|null $navigationGroup = 'Engagement';

    protected static ?int $navigationSort = 18;

    protected static ?string $modelLabel = 'Crédit de parrainage';

    protected static ?string $pluralModelLabel = 'Crédits de parrainage';

    public static function form(Schema $schema): Schema
    {
        return ReferralCreditForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReferralCreditsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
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
            'index' => ListReferralCredits::route('/'),
            'create' => CreateReferralCredit::route('/create'),
            'edit' => EditReferralCredit::route('/{record}/edit'),
        ];
    }
}
