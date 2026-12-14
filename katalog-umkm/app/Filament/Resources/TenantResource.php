<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TenantResource\Pages;
use App\Models\Tenant;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/** Khusus Super Admin: kelola toko (klien SaaS). */
class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'Platform';

    protected static ?string $modelLabel = 'Toko';

    protected static ?string $pluralModelLabel = 'Toko';

    public static function storeFields(bool $withAdminFields = true): array
    {
        return array_values(array_filter([
            Forms\Components\TextInput::make('name')
                ->label('Nama Toko')
                ->required()
                ->maxLength(100)
                ->live(onBlur: true)
                ->afterStateUpdated(function (?string $operation, ?string $state, Set $set) use ($withAdminFields) {
                    if ($withAdminFields && $operation === 'create') {
                        $set('slug', Str::slug((string) $state));
                    }
                }),
            $withAdminFields ? Forms\Components\TextInput::make('slug')
                ->label('Slug URL Katalog')
                ->prefix(url('/toko') . '/')
                ->required()
                ->maxLength(60)
                ->alphaDash()
                ->unique(ignoreRecord: true) : null,
            Forms\Components\TextInput::make('whatsapp_number')
                ->label('Nomor WhatsApp')
                ->tel()
                ->required()
                ->regex('/^(\+?62|0)8[0-9]{7,12}$/')
                ->validationMessages(['regex' => 'Format nomor WA tidak valid. Contoh: 081234567890'])
                ->helperText('Pesanan pelanggan akan dikirim ke nomor ini.'),
            Forms\Components\TextInput::make('opening_hours')
                ->label('Jam Buka')
                ->placeholder('Senin–Sabtu, 08.00–17.00')
                ->maxLength(100),
            Forms\Components\Textarea::make('description')
                ->label('Deskripsi Singkat')
                ->rows(3)
                ->maxLength(500)
                ->columnSpanFull(),
            Forms\Components\Textarea::make('address')
                ->label('Alamat')
                ->rows(2)
                ->maxLength(500)
                ->columnSpanFull(),
            Forms\Components\ColorPicker::make('theme_color')
                ->label('Warna Tema')
                ->default('#16a34a')
                ->regex('/^#[0-9a-fA-F]{6}$/'),
            Forms\Components\FileUpload::make('logo')
                ->image()
                ->disk('public')
                ->directory('logos')
                ->maxSize(1024)
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
            $withAdminFields ? Forms\Components\Toggle::make('is_active')
                ->label('Toko aktif (langganan berjalan)')
                ->default(true) : null,
        ]));
    }

    public static function form(Form $form): Form
    {
        return $form->schema(static::storeFields())->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('logo')->disk('public')->circular()->label(''),
                Tables\Columns\TextColumn::make('name')->label('Toko')->searchable()->sortable()
                    ->description(fn (Tenant $record) => '/toko/' . $record->slug),
                Tables\Columns\TextColumn::make('whatsapp_number')->label('WhatsApp'),
                Tables\Columns\TextColumn::make('products_count')->label('Produk')->counts('products')->badge(),
                Tables\Columns\TextColumn::make('orders_count')->label('Pesanan')->counts('orders')->badge(),
                Tables\Columns\IconColumn::make('is_active')->label('Aktif')->boolean(),
                Tables\Columns\TextColumn::make('created_at')->label('Bergabung')->date('d M Y')->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Aktif'),
            ])
            ->actions([
                Tables\Actions\Action::make('catalog')
                    ->label('Katalog')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Tenant $record) => $record->catalogUrl(), shouldOpenInNewTab: true),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'edit' => Pages\EditTenant::route('/{record}/edit'),
        ];
    }
}
