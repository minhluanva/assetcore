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
        $tabs = ['all' => Tab::make(__('All'))];

        $locations = DeviceLocation::active()->get();

        foreach ($locations as $location) {
            $tabs['location_' . $location->id] = Tab::make($location->name)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('rack', fn ($q) => $q->where('location_id', $location->id)));
        }

        return $tabs;
    }
}
