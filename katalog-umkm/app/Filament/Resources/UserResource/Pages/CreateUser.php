<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** Cegah eskalasi hak akses: Owner hanya bisa membuat Staff di tokonya sendiri. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = auth()->user();

        if (! $actor->isSuperAdmin()) {
            $data['role'] = User::ROLE_STAFF;
            $data['tenant_id'] = $actor->tenant_id;
        } elseif (($data['role'] ?? null) === User::ROLE_SUPER_ADMIN) {
            $data['tenant_id'] = null;
        }

        return $data;
    }
}
