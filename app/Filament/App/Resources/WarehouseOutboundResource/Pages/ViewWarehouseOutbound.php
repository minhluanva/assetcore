<?php

// ============================================
// app/Filament/App/Resources/WarehouseOutboundResource/Pages/ViewWarehouseOutbound.php
namespace App\Filament\App\Resources\WarehouseOutboundResource\Pages;

use App\Filament\App\Resources\WarehouseOutboundResource;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Form;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewWarehouseOutbound extends ViewRecord
{
    protected static string $resource = WarehouseOutboundResource::class;

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Thông Tin Xuất Kho')
                    ->schema([
                        TextInput::make('peripheralType.peripherals_type')
                            ->label('Loại Thiết Bị')
                            ->disabled(),

                        TextInput::make('quantity')
                            ->label('Số Lượng')
                            ->disabled(),

                        TextInput::make('unit_price')
                            ->label('Giá/Cái (Từ Lô FIFO)')
                            ->disabled()
                            ->money('VND'),

                        TextInput::make('department')
                            ->label('Bộ Phận Nhận')
                            ->disabled(),

                        TextInput::make('outbound_month')
                            ->label('Tháng Xuất')
                            ->disabled(),

                        TextInput::make('outbound_date')
                            ->label('Ngày Xuất')
                            ->disabled(),
                    ])->columns(2),

                Section::make('Thông Tin Lô Hàng (FIFO)')
                    ->schema([
                        TextInput::make('inbound.warehouse_month')
                            ->label('Tháng Nhập')
                            ->disabled(),

                        TextInput::make('inbound.warehouse_date')
                            ->label('Ngày Nhập')
                            ->disabled(),

                        TextInput::make('inbound.supplier')
                            ->label('Nhà Cung Cấp')
                            ->disabled(),

                        TextInput::make('inbound.quantity')
                            ->label('Tổng Số Lượng Lô')
                            ->disabled(),
                    ])->columns(2),

                Section::make('Ghi Chú')
                    ->schema([
                        Textarea::make('notes')
                            ->label('Ghi Chú')
                            ->disabled(),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

