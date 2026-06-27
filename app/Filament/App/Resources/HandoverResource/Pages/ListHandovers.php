<?php

namespace App\Filament\App\Resources\HandoverResource\Pages;

use App\Filament\App\Resources\HandoverResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListHandovers extends ListRecords
{
    protected static string $resource = HandoverResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // User không được tự tạo biên bản bàn giao
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => \Filament\Resources\Components\Tab::make(__('All')),
            'pending' => \Filament\Resources\Components\Tab::make(__('Pending'))
                ->modifyQueryUsing(fn ($query) => $query->whereHas('approvalRequest', fn ($q) => $q->where('status', 'pending'))),
            'completed' => \Filament\Resources\Components\Tab::make(__('Completed'))
                ->modifyQueryUsing(fn ($query) => $query->whereHas('approvalRequest', fn ($q) => $q->where('status', 'approved'))),
            'rejected' => \Filament\Resources\Components\Tab::make(__('Rejected'))
                ->modifyQueryUsing(fn ($query) => $query->whereHas('approvalRequest', fn ($q) => $q->where('status', 'rejected'))),
        ];
    }
}
