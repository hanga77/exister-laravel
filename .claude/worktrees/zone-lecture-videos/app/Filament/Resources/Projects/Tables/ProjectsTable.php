<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('featured')
                    ->label('Image')
                    ->collection('featured'),
                TextColumn::make('title')->label('Titre')->searchable()->sortable(),
                TextColumn::make('status')->label('Statut')
                    ->formatStateUsing(fn (ProjectStatus $state) => $state->label())
                    ->badge(),
                TextColumn::make('goal_amount')->label('Objectif')->numeric()->sortable(),
                TextColumn::make('collected')
                    ->label('Collecté')
                    ->state(fn (Project $record): string => number_format((float) $record->collectedAmount(), 0, ',', ' ').' '.$record->currency)
                    ->color('success'),
                TextColumn::make('progress')
                    ->label('Avancement')
                    ->state(function (Project $record): string {
                        if (! $record->goal_amount || (float) $record->goal_amount <= 0) {
                            return '—';
                        }

                        $pourcentage = min(100, (int) round(((float) $record->collectedAmount() / (float) $record->goal_amount) * 100));

                        return "{$pourcentage} %";
                    })
                    ->badge()
                    ->color(function (Project $record): string {
                        if (! $record->goal_amount || (float) $record->goal_amount <= 0) {
                            return 'gray';
                        }

                        $pourcentage = ((float) $record->collectedAmount() / (float) $record->goal_amount) * 100;

                        return match (true) {
                            $pourcentage >= 100 => 'success',
                            $pourcentage >= 50 => 'warning',
                            default => 'danger',
                        };
                    }),
                IconColumn::make('is_published')->label('Publié')->boolean(),
                TextColumn::make('updated_at')->label('Modifié le')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
