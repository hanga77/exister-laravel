<?php

namespace App\Filament\Resources\DonorGalleryImages;

use App\Filament\Resources\DonorGalleryImages\Pages\CreateDonorGalleryImage;
use App\Filament\Resources\DonorGalleryImages\Pages\EditDonorGalleryImage;
use App\Filament\Resources\DonorGalleryImages\Pages\ListDonorGalleryImages;
use App\Filament\Resources\DonorGalleryImages\Schemas\DonorGalleryImageForm;
use App\Filament\Resources\DonorGalleryImages\Tables\DonorGalleryImagesTable;
use App\Models\DonorGalleryImage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DonorGalleryImageResource extends Resource
{
    protected static ?string $model = DonorGalleryImage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|\UnitEnum|null $navigationGroup = 'Orphelinats';

    protected static ?int $navigationSort = 40;

    protected static ?string $modelLabel = 'Photo donateur';

    protected static ?string $pluralModelLabel = 'Galerie des donateurs';

    public static function form(Schema $schema): Schema
    {
        return DonorGalleryImageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DonorGalleryImagesTable::configure($table);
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
            'index' => ListDonorGalleryImages::route('/'),
            'create' => CreateDonorGalleryImage::route('/create'),
            'edit' => EditDonorGalleryImage::route('/{record}/edit'),
        ];
    }
}
