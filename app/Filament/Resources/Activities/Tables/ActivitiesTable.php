<?php

namespace App\Filament\Resources\Activities\Tables;

use App\Enums\ActivityStatus;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Services\Facebook\FacebookGraphService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;

class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('center.name')
                    ->label('Orphelinat / foyer')
                    ->searchable(),
                TextColumn::make('title')
                    ->label('Titre')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Statut')
                    ->formatStateUsing(fn (ActivityStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (ActivityStatus $state) => match ($state) {
                        ActivityStatus::Planned => 'warning',
                        ActivityStatus::Completed => 'success',
                    }),
                TextColumn::make('date')
                    ->label('Date')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('facebook_published_at')
                    ->label('Publiée sur Facebook le')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Non publiée')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('publishToFacebook')
                    ->label('Publier sur Facebook')
                    ->visible(fn (Activity $record) => is_null($record->facebook_published_at) && auth()->user()?->role === UserRole::Admin)
                    ->requiresConfirmation()
                    ->modalDescription('Cette activité sera publiée sur la page Facebook de l\'association. Cette action est irréversible depuis l\'administration.')
                    ->action(function (Activity $record) {
                        if (auth()->user()?->role !== UserRole::Admin) {
                            // visible() n'est qu'un filtre de rendu et n'est pas revalide cote
                            // serveur par Filament : sans cette verification, un appel direct de
                            // l'action (contournant l'UI) permettrait a un Editor de publier sur
                            // la page Facebook publique de l'association.
                            Notification::make()
                                ->title('Seul un administrateur peut publier sur Facebook.')
                                ->danger()
                                ->send();

                            return;
                        }

                        if ($record->facebook_published_at !== null) {
                            // Double-clic sur l'action, deux onglets admin ouverts, ou retry
                            // apres un timeout : ne jamais republier une activite deja marquee
                            // comme publiee. visible() n'est qu'un filtre de rendu et n'est pas
                            // revalide cote serveur par Filament avant l'execution de l'action.
                            Notification::make()
                                ->title('Cette activité est déjà publiée sur Facebook.')
                                ->warning()
                                ->send();

                            return;
                        }

                        try {
                            $postId = app(FacebookGraphService::class)->publishActivity($record);

                            $record->update([
                                'facebook_post_id' => $postId,
                                'facebook_published_at' => now(),
                            ]);

                            Notification::make()
                                ->title('Activité publiée sur Facebook')
                                ->success()
                                ->send();
                        } catch (ConnectionException $e) {
                            Notification::make()
                                ->title('Échec de la publication Facebook')
                                ->body('La connexion à Facebook a échoué — la publication a peut-être tout de même abouti, vérifiez la page Facebook avant de réessayer.')
                                ->danger()
                                ->send();
                        } catch (RuntimeException $e) {
                            Notification::make()
                                ->title('Échec de la publication Facebook')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
