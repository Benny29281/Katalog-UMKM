<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Support\TenantFields;
use App\Models\Order;
use Filament\Forms;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Penjualan';

    protected static ?string $modelLabel = 'Pesanan';

    protected static ?string $pluralModelLabel = 'Pesanan';

    protected static ?string $recordTitleAttribute = 'code';

    public static function getNavigationBadge(): ?string
    {
        $count = Order::where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /** Aksi ubah status — dipakai di tabel & halaman detail. */
    public static function changeStatusAction(string $class): mixed
    {
        return $class::make('changeStatus')
            ->label('Ubah Status')
            ->icon('heroicon-o-arrow-path')
            ->authorize(fn (Order $record) => auth()->user()->can('update', $record))
            ->fillForm(fn (Order $record) => ['status' => $record->status])
            ->form([
                Forms\Components\Select::make('status')
                    ->options(Order::STATUSES)
                    ->required(),
            ])
            ->action(function (Order $record, array $data) {
                $record->update(['status' => $data['status']]);
                Notification::make()->success()->title('Status pesanan diperbarui')->send();
            });
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Pesanan')->schema([
                Infolists\Components\TextEntry::make('code')->label('Kode')->copyable(),
                Infolists\Components\TextEntry::make('status')->badge()
                    ->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => Order::STATUS_COLORS[$state] ?? 'gray'),
                Infolists\Components\TextEntry::make('created_at')->label('Tanggal')->dateTime('d M Y H:i'),
                Infolists\Components\TextEntry::make('total')->label('Total')
                    ->formatStateUsing(fn ($state) => TenantFields::rupiah($state))
                    ->weight('bold'),
            ])->columns(4),

            Infolists\Components\Section::make('Pelanggan')->schema([
                Infolists\Components\TextEntry::make('customer_name')->label('Nama'),
                Infolists\Components\TextEntry::make('customer_phone')->label('No. HP')->copyable(),
                Infolists\Components\TextEntry::make('customer_address')->label('Alamat')->placeholder('-')->columnSpanFull(),
                Infolists\Components\TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
            ])->columns(2),

            Infolists\Components\Section::make('Item Pesanan')->schema([
                Infolists\Components\RepeatableEntry::make('items')->hiddenLabel()->schema([
                    Infolists\Components\TextEntry::make('product_name')->label('Produk'),
                    Infolists\Components\TextEntry::make('quantity')->label('Qty'),
                    Infolists\Components\TextEntry::make('unit_price')->label('Harga Satuan')
                        ->formatStateUsing(fn ($state) => TenantFields::rupiah($state)),
                    Infolists\Components\TextEntry::make('line_total')->label('Subtotal')
                        ->formatStateUsing(fn ($state) => TenantFields::rupiah($state)),
                ])->columns(4),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('tenant.name')->label('Toko')
                    ->visible(fn () => TenantFields::isSuperAdmin()),
                Tables\Columns\TextColumn::make('customer_name')->label('Pelanggan')->searchable()
                    ->description(fn (Order $record) => $record->customer_phone),
                Tables\Columns\TextColumn::make('total')->label('Total')->sortable()
                    ->formatStateUsing(fn ($state) => TenantFields::rupiah($state)),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => Order::STATUS_COLORS[$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('created_at')->label('Tanggal')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(Order::STATUSES),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                static::changeStatusAction(Tables\Actions\Action::class),
                Tables\Actions\Action::make('whatsapp')
                    ->label('Chat')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(fn (Order $record) => $record->customerWhatsappUrl(), shouldOpenInNewTab: true),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}
