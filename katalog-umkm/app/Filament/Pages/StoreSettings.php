<?php

namespace App\Filament\Pages;

use App\Filament\Resources\TenantResource;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/** Owner mengatur profil tokonya sendiri (nama, WA, alamat, logo, warna). */
class StoreSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'Pengaturan Toko';

    protected static ?string $slug = 'pengaturan-toko';

    protected static string $view = 'filament.pages.store-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public function mount(): void
    {
        $this->form->fill(auth()->user()->tenant->attributesToArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema(TenantResource::storeFields(withAdminFields: false))
            ->columns(2)
            ->model(auth()->user()->tenant)
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('catalog')
                ->label('Buka Katalog')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(auth()->user()->tenant->catalogUrl(), shouldOpenInNewTab: true),
        ];
    }

    public function save(): void
    {
        $tenant = auth()->user()->tenant;
        abort_unless(auth()->user()->can('update', $tenant), 403);

        $tenant->update($this->form->getState());

        Notification::make()->success()->title('Pengaturan toko disimpan')->send();
    }
}
