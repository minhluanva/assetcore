<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AssignmentResource;
use App\Models\Hardware;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BitlockerStatsOverview extends BaseWidget
{
    protected static ?string $pollingInterval = null;

    protected $listeners = [
        'bitlocker-config-updated' => '$refresh',
    ];

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $stats = Hardware::getBitlockerCoverageStats();
        $laptop = $stats['laptop'];
        $desktop = $stats['desktop'];

        $laptopTypeId = $laptop['type_ids'][0] ?? 1;
        $desktopTypeId = $desktop['type_ids'][0] ?? 2;
        $exemptOrReasonTotal = (int) ($stats['exempt_by_status_total'] ?? 0) + (int) ($stats['with_reason_total'] ?? 0);

        $reasonParts = [];
        foreach (($stats['reasons_breakdown'] ?? []) as $item) {
            $reasonParts[] = "{$item['reason']} ({$item['total']})";
        }
        $reasonSummary = !empty($reasonParts)
            ? \Illuminate\Support\Str::limit(implode(' • ', $reasonParts), 68)
            : __('No machines with exemption reasons');

        return [
            Stat::make(
                __('BitLocker Enabled'),
                "{$stats['enabled_total']} / {$stats['grand_total']}"
            )
                ->description(__('Not installed: :pending • Installed: :enabled • Cannot install: :cannot • Total: :total (:pct%)', [
                    'pending' => $stats['pending_total'],
                    'enabled' => $stats['enabled_total'],
                    'cannot' => $stats['cannot_install_total'],
                    'total' => $stats['grand_total'],
                    'pct' => $stats['coverage_pct'],
                ]))
                ->descriptionIcon('heroicon-m-shield-check')
                ->color($stats['enabled_total'] > 0 ? 'success' : 'gray')
                ->url(AssignmentResource::getUrl('index', [
                    'tableFilters' => [
                        'bitlocker_status' => ['value' => 'enabled'],
                    ],
                ])),

            Stat::make(
                __('Laptop BitLocker'),
                "{$laptop['enabled']} / {$laptop['grand_total']}"
            )
                ->description(__('Not installed: :pending • Installed: :enabled • Cannot install: :cannot • Total: :total (:pct%)', [
                    'pending' => $laptop['pending'],
                    'enabled' => $laptop['enabled'],
                    'cannot' => $laptop['cannot_install'],
                    'total' => $laptop['grand_total'],
                    'pct' => $laptop['pct'],
                ]))
                ->descriptionIcon('heroicon-m-computer-desktop')
                ->color($laptop['enabled'] > 0 ? 'info' : 'gray')
                ->url(AssignmentResource::getUrl('index', [
                    'tableFilters' => [
                        'hardware_type' => ['value' => (string) $laptopTypeId],
                        'bitlocker_status' => ['value' => 'enabled'],
                    ],
                ])),

            Stat::make(
                __('Desktop BitLocker'),
                "{$desktop['enabled']} / {$desktop['grand_total']}"
            )
                ->description(__('Not installed: :pending • Installed: :enabled • Cannot install: :cannot • Total: :total (:pct%)', [
                    'pending' => $desktop['pending'],
                    'enabled' => $desktop['enabled'],
                    'cannot' => $desktop['cannot_install'],
                    'total' => $desktop['grand_total'],
                    'pct' => $desktop['pct'],
                ]))
                ->descriptionIcon('heroicon-m-tv')
                ->color($desktop['enabled'] > 0 ? 'primary' : 'gray')
                ->url(AssignmentResource::getUrl('index', [
                    'tableFilters' => [
                        'hardware_type' => ['value' => (string) $desktopTypeId],
                        'bitlocker_status' => ['value' => 'enabled'],
                    ],
                ])),

            Stat::make(
                __('Not Installed (With Reason / Exempt)'),
                (string) $exemptOrReasonTotal
            )
                ->description($reasonSummary)
                ->descriptionIcon('heroicon-m-information-circle')
                ->color('gray')
                ->url(AssignmentResource::getUrl('index', [
                    'tableFilters' => [
                        'bitlocker_status' => ['value' => 'not_applicable'],
                    ],
                ])),
        ];
    }
}
