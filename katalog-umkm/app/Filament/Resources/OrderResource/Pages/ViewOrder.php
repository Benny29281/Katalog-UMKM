<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            OrderResource::changeStatusAction(Actions\Action::class),
            Actions\Action::make('whatsapp')
                ->label('Chat Pelanggan')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('success')
                ->url(fn (Order $record) => $record->customerWhatsappUrl(), shouldOpenInNewTab: true),
            Actions\DeleteAction::make(),
        ];
    }
}
