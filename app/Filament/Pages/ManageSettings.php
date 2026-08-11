<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageSettings extends Page
{
    protected string $view = 'filament.pages.manage-settings';

    protected static ?string $navigationLabel = 'Réglages';

    protected static ?string $title = 'Réglages du site';

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 20;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user?->role === UserRole::Admin;
    }

    public function mount(): void
    {
        $this->form->fill($this->getRecord()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    TextInput::make('site_name')->label('Nom du site')->required()->maxLength(255),
                    TextInput::make('tagline')->label('Slogan')->maxLength(255),
                    TextInput::make('contact_email')->label('Email de contact')->email()->maxLength(255),
                    TextInput::make('contact_phone')->label('Téléphone de contact')->tel()->maxLength(30),
                    TextInput::make('address')->label('Adresse')->maxLength(255),
                    TextInput::make('facebook_url')->label('Lien Facebook')->url()->maxLength(255),
                    TextInput::make('whatsapp_number')->label('Numéro WhatsApp')->tel()->maxLength(30),
                    SpatieMediaLibraryFileUpload::make('logo')
                        ->label('Logo')
                        ->collection('logo')
                        ->image()
                        ->imageEditor(),
                    SpatieMediaLibraryFileUpload::make('favicon')
                        ->label('Favicon')
                        ->collection('favicon')
                        ->image(),
                    SpatieMediaLibraryFileUpload::make('loader')
                        ->label('Image de chargement (préloader)')
                        ->collection('loader')
                        ->image(),
                    SpatieMediaLibraryFileUpload::make('default_avatar')
                        ->label('Photo par défaut (personne sans photo)')
                        ->helperText('Utilisée pour les membres d\'équipe et responsables de centre qui n\'ont pas encore de photo.')
                        ->collection('default_avatar')
                        ->image(),
                    SpatieMediaLibraryFileUpload::make('default_placeholder')
                        ->label('Image par défaut (contenu sans photo)')
                        ->helperText('Utilisée pour les projets, articles, événements, orphelinats et partenaires sans photo.')
                        ->collection('default_placeholder')
                        ->image(),
                ])
                    ->columns(2)
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Enregistrer')
                                ->submit('save'),
                        ]),
                    ]),
            ])
            ->record($this->getRecord())
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $record = $this->getRecord();
        $record->fill($data);
        $record->save();

        Notification::make()
            ->title('Réglages enregistrés')
            ->success()
            ->send();
    }

    public function getRecord(): Setting
    {
        return Setting::current();
    }
}
