<?php

namespace App\Filament\Resources\AssetResource\Pages;

use App\Filament\Resources\AssetResource;
use App\Models\AssetStatus;
use Filament\Actions;
use Illuminate\Database\Eloquent\Builder;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\AssetResource\Actions\ImportAssetsAction;
use Filament\Resources\Components\Tab;

class ListAssets extends ListRecords
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportAssetsAction::make(),
            Actions\Action::make('export_asset_report')
                ->label('Export Assets')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->url(route('export.asset-report'))
                ->openUrlInNewTab()
                ->extraAttributes([
                    'class' => 'bg-green-600 hover:bg-green-700'
                ]),
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $activeStatusId = AssetStatus::query()
            ->where('asset_status', 'Active')
            ->value('id');

        $inactiveStatusId = AssetStatus::query()
            ->where('asset_status', 'Inactive')
            ->value('id');

        return [
            'all' => Tab::make(__('All Assets')),
            'active' => Tab::make(__('Assigned (Active)'))
                ->icon('heroicon-m-user-group')
                ->modifyQueryUsing(
                    fn(Builder $query) => $activeStatusId
                        ? $query->where('asset_status', $activeStatusId)
                        : $query
                ),
            'inactive' => Tab::make(__('In Stock (Inactive)'))
                ->icon('heroicon-m-archive-box')
                ->modifyQueryUsing(
                    fn(Builder $query) => $inactiveStatusId
                        ? $query->where('asset_status', $inactiveStatusId)
                        : $query
                ),
        ];
    }
}
