<?php

namespace App\Filament\Resources\DeviceResource\Pages;

use App\Filament\Resources\DeviceResource;
use App\Models\DeviceLocation;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListDevices extends ListRecords
{
    protected static string $resource = DeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export_excel_all')
                ->label(__('Export Excel All'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    $records = $this->getFilteredTableQuery()->get();
                    return \Maatwebsite\Excel\Facades\Excel::download(
                        new \App\Exports\DeviceExport($records),
                        'devices_all_' . now()->format('Y_m_d_His') . '.xlsx'
                    );
                }),
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make(__('All'))
                ->icon('heroicon-o-list-bullet'),

            'in_rack' => Tab::make(__('In Rack'))
                ->icon('heroicon-o-server')
                ->badge(\App\Models\Device::whereNotNull('rack_id')->count())
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('rack_id')),

            'off_rack' => Tab::make(__('Off-Rack'))
                ->icon('heroicon-o-signal')
                ->badge(\App\Models\Device::whereNull('rack_id')->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('rack_id')),
        ];

        $locations = DeviceLocation::active()->orderBy('name', 'asc')->get();

        foreach ($locations as $location) {
            $tabs['location_' . $location->id] = Tab::make('🏢 ' . $location->name)
                ->badge(\App\Models\Device::where(function ($sub) use ($location) {
                    $sub->where('location_id', $location->id)
                        ->orWhereHas('rack', fn ($q) => $q->where('location_id', $location->id));
                })->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where(function ($sub) use ($location) {
                    $sub->where('location_id', $location->id)
                        ->orWhereHas('rack', fn ($q) => $q->where('location_id', $location->id));
                }));
        }

        return $tabs;
    }
}
