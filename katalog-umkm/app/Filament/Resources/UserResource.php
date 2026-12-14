<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Support\TenantFields;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    /** Owner hanya melihat user di tokonya sendiri (isolasi tenant). */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && ! $user->isSuperAdmin()) {
            $query->where('tenant_id', $user->tenant_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Nama')->required()->maxLength(100),
            Forms\Components\TextInput::make('email')->email()->required()->maxLength(150)
                ->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('password')
                ->label('Kata Sandi')
                ->password()
                ->revealable()
                ->rule(Password::min(8)->letters()->numbers())
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn (?string $state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? 'Kosongkan jika tidak ingin mengubah.' : null),
            Forms\Components\Select::make('role')
                ->label('Peran')
                ->options(fn () => TenantFields::isSuperAdmin()
                    ? User::ROLES
                    : [User::ROLE_STAFF => User::ROLES[User::ROLE_STAFF]])
                ->default(User::ROLE_STAFF)
                ->required()
                ->live()
                ->visible(fn () => TenantFields::isSuperAdmin()),
            Forms\Components\Select::make('tenant_id')
                ->label('Toko')
                ->relationship('tenant', 'name')
                ->searchable()
                ->preload()
                ->required(fn (Get $get) => $get('role') !== User::ROLE_SUPER_ADMIN)
                ->visible(fn (Get $get) => TenantFields::isSuperAdmin() && $get('role') !== User::ROLE_SUPER_ADMIN),
            Forms\Components\Toggle::make('is_active')->label('Aktif')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama')->searchable(),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('role')->label('Peran')->badge()
                    ->formatStateUsing(fn ($state) => User::ROLES[$state] ?? $state),
                Tables\Columns\TextColumn::make('tenant.name')->label('Toko')->placeholder('-')
                    ->visible(fn () => TenantFields::isSuperAdmin()),
                Tables\Columns\IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
