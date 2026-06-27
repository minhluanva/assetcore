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
