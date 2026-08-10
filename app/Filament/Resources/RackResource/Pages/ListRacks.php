<?php

namespace App\Filament\Resources\RackResource\Pages;

use App\Filament\Actions\ImportRacksAction;
use App\Filament\Resources\RackResource;
use App\Models\DeviceLocation;
use App\Models\Rack;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListRacks extends ListRecords
{
    protected static string $resource = RackResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportRacksAction::make(),
            Actions\Action::make('createBatch')
                ->label(__('Tạo hàng loạt Rack'))
                ->color('success')
                ->icon('heroicon-o-rectangle-stack')
                ->modalHeading(__('Tạo hàng loạt tủ Rack (Batch Create)'))
                ->modalWidth('md')
                ->form([
                    Forms\Components\TextInput::make('prefix')
                        ->label(__('Tiền tố tên tủ Rack (Prefix)'))
                        ->default('Rack-A-')
                        ->required(),
                    Forms\Components\TextInput::make('start_num')
                        ->label(__('Từ số'))
                        ->numeric()
                        ->default(1)
                        ->required(),
                    Forms\Components\TextInput::make('end_num')
                        ->label(__('Đến số'))
                        ->numeric()
                        ->default(10)
                        ->required(),
                    Forms\Components\Select::make('location_id')
                        ->label(__('Phòng máy (Location)'))
                        ->options(DeviceLocation::active()->pluck('name', 'id'))
                        ->searchable()
                        ->required(),
                    Forms\Components\TextInput::make('position_detail')
                        ->label(__('Detailed Position / Room'))
                        ->placeholder(__('e.g. Server Room 2nd Floor, Row B')),
                    Forms\Components\TextInput::make('total_u_slots')
                        ->label(__('Số U mỗi tủ'))
                        ->numeric()
                        ->default(42)
                        ->required(),
                ])
                ->action(function (array $data) {
                    $start = (int) $data['start_num'];
                    $end = (int) $data['end_num'];
                    if ($end < $start) {
                        Notification::make()->title(__('Số kết thúc phải lớn hơn hoặc bằng số bắt đầu.'))->danger()->send();
                        return;
                    }

                    $count = 0;
                    for ($i = $start; $i <= $end; $i++) {
                        $name = sprintf('%s%02d', $data['prefix'], $i);
                        Rack::create([
                            'name' => $name,
                            'position_detail' => $data['position_detail'] ?? null,
                            'total_u_slots' => $data['total_u_slots'],
                            'location_id' => $data['location_id'],
                            'status' => 'active',
                        ]);
                        $count++;
                    }

                    Notification::make()->title(__("Đã tạo thành công :count tủ Rack", ['count' => $count]))->success()->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
