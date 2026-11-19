<?php

namespace App\Filament\Resources\HandoverResource\Pages;

use App\Filament\Resources\HandoverResource;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Livewire\Attributes\Url;

class ListHandovers extends ListRecords
{
    protected static string $resource = HandoverResource::class;

    #[Url]
    public ?string $activeTab = 'needs_signature';

    protected function getHeaderActions(): array
    {
        return [
            // Khong tao o day, tao tu Assignment Table.
        ];
    }

    public function getTabs(): array
    {
        $needsSignatureCount = HandoverResource::scopeNeedsCurrentUserSignature(\App\Models\Handover::query())->count();
        $allCount = \App\Models\Handover::count();
        $pendingCount = \App\Models\Handover::fullySigned()->whereDoesntHave('accountingLogs')->count();
        $sentCount = \App\Models\Handover::whereHas('latestAccountingLog', fn($q) => $q->where('status', 'sent'))->count();
        $failedCount = \App\Models\Handover::whereHas('latestAccountingLog', fn($q) => $q->where('status', 'failed'))->count();

        return [
            'needs_signature' => Tab::make(__('To Sign'))
                ->icon('heroicon-o-pencil-square')
                ->badge($needsSignatureCount)
                ->badgeColor($needsSignatureCount > 0 ? 'warning' : 'gray')
                ->modifyQueryUsing(fn($query) => HandoverResource::scopeNeedsCurrentUserSignature($query)),
            'all' => Tab::make(__('All'))
                ->badge($allCount),
            'accounting_pending' => Tab::make(__('Not sent to Accounting'))
                ->badge($pendingCount)
                ->badgeColor($pendingCount > 0 ? 'warning' : 'gray')
                ->modifyQueryUsing(fn($query) => $query->fullySigned()->whereDoesntHave('accountingLogs')),
            'accounting_sent' => Tab::make(__('Sent to Accounting'))
                ->badge($sentCount)
                ->badgeColor('success')
                ->modifyQueryUsing(fn($query) => $query->whereHas('latestAccountingLog', fn($q) => $q->where('status', 'sent'))),
            'accounting_failed' => Tab::make(__('Accounting delivery failed'))
                ->badge($failedCount)
                ->badgeColor($failedCount > 0 ? 'danger' : 'gray')
                ->modifyQueryUsing(fn($query) => $query->whereHas('latestAccountingLog', fn($q) => $q->where('status', 'failed'))),
        ];
    }
}