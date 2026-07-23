<?php

namespace App\Filament\App\Resources\HandoverResource\Pages;

use App\Filament\App\Resources\HandoverResource;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;

class ListHandovers extends ListRecords
{
    protected static string $resource = HandoverResource::class;

    public ?string $activeTab = 'needs_signature';

    protected function getHeaderActions(): array
    {
        return [
            // User khong duoc tu tao bien ban ban giao.
        ];
    }

    public function getTabs(): array
    {
        return [
            'needs_signature' => Tab::make(__('To Sign'))
                ->icon('heroicon-o-pencil-square')
                ->modifyQueryUsing(fn($query) => HandoverResource::scopeNeedsCurrentUserSignature($query)),
            'all' => Tab::make(__('All')),
            'pending' => Tab::make(__('Pending'))
                ->modifyQueryUsing(fn($query) => $query->whereHas('approvalRequest', fn($q) => $q->where('status', 'pending'))),
            'completed' => Tab::make(__('Completed'))
                ->modifyQueryUsing(fn($query) => $query->whereHas('approvalRequest', fn($q) => $q->where('status', 'approved'))),
            'rejected' => Tab::make(__('Rejected'))
                ->modifyQueryUsing(fn($query) => $query->whereHas('approvalRequest', fn($q) => $q->where('status', 'rejected'))),
        ];
    }
}