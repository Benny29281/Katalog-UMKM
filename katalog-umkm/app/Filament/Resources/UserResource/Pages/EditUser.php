<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    /** Owner tidak bisa mengubah peran / toko siapa pun (termasuk dirinya). */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $actor = auth()->user();

        if (! $actor->isSuperAdmin()) {
            unset($data['role'], $data['tenant_id']);
        } elseif (($data['role'] ?? null) === User::ROLE_SUPER_ADMIN) {
            $data['tenant_id'] = null;
        }

        // Jangan sampai user menonaktifkan akunnya sendiri.
        if ($this->record->id === $actor->id) {
            $data['is_active'] = true;
        }

        return $data;
    }
}
