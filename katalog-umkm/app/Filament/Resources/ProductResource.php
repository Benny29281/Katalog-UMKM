<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Support\TenantFields;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Katalog';

    protected static ?string $modelLabel = 'Produk';

    protected static ?string $pluralModelLabel = 'Produk';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'sku'];
    }

    /** Staff hanya boleh mengubah stok & status aktif. */
    protected static function lockedForStaff(): \Closure
    {
        return fn () => (bool) auth()->user()?->isStaff();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Group::make([
                Forms\Components\Section::make('Informasi Produk')->schema([
                    TenantFields::tenantSelect()->disabled(static::lockedForStaff()),

                    Forms\Components\TextInput::make('name')
                        ->label('Nama Produk')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (string $operation, ?string $state, Set $set) {
                            if ($operation === 'create') {
                                $set('slug', Str::slug((string) $state));
                            }
                        })
                        ->disabled(static::lockedForStaff()),

                    Forms\Components\TextInput::make('slug')
                        ->required()
                        ->maxLength(255)
                        ->alphaDash()
                        ->unique(ignoreRecord: true, modifyRuleUsing: TenantFields::uniquePerTenant())
                        ->disabled(static::lockedForStaff()),

                    Forms\Components\Select::make('category_id')
                        ->label('Kategori')
                        ->relationship(
                            'category',
                            'name',
                            fn (Builder $query, Get $get) => TenantFields::isSuperAdmin()
                                ? $query->where('tenant_id', $get('tenant_id'))
                                : $query,
                        )
                        ->searchable()
                        ->preload()
                        ->disabled(static::lockedForStaff()),

                    Forms\Components\TextInput::make('sku')
                        ->label('SKU / Kode')
                        ->maxLength(50)
                        ->disabled(static::lockedForStaff()),

                    Forms\Components\Textarea::make('description')
                        ->label('Deskripsi')
                        ->rows(4)
                        ->maxLength(2000)
                        ->columnSpanFull()
                        ->disabled(static::lockedForStaff()),
                ])->columns(2),

                Forms\Components\Section::make('Harga')
                    ->description('Harga grosir otomatis berlaku jika jumlah beli mencapai minimal qty.')
                    ->schema([
                        Forms\Components\TextInput::make('price')
                            ->label('Harga Eceran')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->minValue(0)
                            ->maxValue(1_000_000_000)
                            ->disabled(static::lockedForStaff()),

                        Forms\Components\TextInput::make('wholesale_price')
                            ->label('Harga Grosir')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->lte('price')
                            ->requiredWith('wholesale_min_qty')
                            ->disabled(static::lockedForStaff()),

                        Forms\Components\TextInput::make('wholesale_min_qty')
                            ->label('Minimal Qty Grosir')
                            ->numeric()
                            ->minValue(2)
                            ->requiredWith('wholesale_price')
                            ->disabled(static::lockedForStaff()),
                    ])->columns(3),
            ])->columnSpan(['lg' => 2]),

            Forms\Components\Group::make([
                Forms\Components\Section::make('Status & Stok')->schema([
                    Forms\Components\Toggle::make('is_active')
                        ->label('Tampil di katalog')
                        ->default(true),

                    Forms\Components\TextInput::make('stock')
                        ->label('Stok')
                        ->numeric()
                        ->minValue(0)
                        ->helperText('Kosongkan jika stok tidak dibatasi.'),
                ]),

                Forms\Components\Section::make('Foto')->schema([
                    Forms\Components\FileUpload::make('image')
                        ->hiddenLabel()
                        ->image()
                        ->disk('public')
                        ->directory('products')
                        ->maxSize(2048)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->disabled(static::lockedForStaff()),
                ]),
            ])->columnSpan(['lg' => 1]),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('')->disk('public')->square(),
                Tables\Columns\TextColumn::make('name')->label('Produk')->searchable()->sortable()
                    ->description(fn (Product $record) => $record->category?->name),
                Tables\Columns\TextColumn::make('tenant.name')->label('Toko')->sortable()
                    ->visible(fn () => TenantFields::isSuperAdmin()),
                Tables\Columns\TextColumn::make('price')->label('Harga')->sortable()
                    ->formatStateUsing(fn ($state) => TenantFields::rupiah($state)),
                Tables\Columns\TextColumn::make('wholesale_price')->label('Grosir')
                    ->formatStateUsing(fn ($state, Product $record) => $record->hasWholesale()
                        ? TenantFields::rupiah($state) . " (≥{$record->wholesale_min_qty})"
                        : '-')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('stock')->label('Stok')->sortable()
                    ->placeholder('∞')
                    ->badge()
                    ->color(fn ($state) => $state === null ? 'gray' : ($state <= 5 ? 'danger' : 'success')),
                Tables\Columns\ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')->label('Kategori')->relationship('category', 'name'),
                Tables\Filters\TernaryFilter::make('is_active')->label('Aktif'),
                Tables\Filters\Filter::make('low_stock')->label('Stok menipis (≤ 5)')
                    ->query(fn (Builder $query) => $query->whereNotNull('stock')->where('stock', '<=', 5)),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
