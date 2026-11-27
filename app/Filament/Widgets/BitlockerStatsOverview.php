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
                "{$stats['enabled_total']} / {$stats['total_computers']}"
            )
                ->description(__(':pct% of required computers • :pending not enabled', [
                    'pct' => $stats['coverage_pct'],
                    'pending' => $stats['not_enabled_total'],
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
                "{$laptop['enabled']} / {$laptop['total']}"
            )
                ->description(__(':pct% enabled • :pending not enabled', [
                    'pct' => $laptop['pct'],
                    'pending' => $laptop['not_enabled'],
                ]) . ($stats['exempt_by_status_laptop'] > 0 ? ' (+' . $stats['exempt_by_status_laptop'] . ' ' . __('exempt') . ')' : ''))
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
                "{$desktop['enabled']} / {$desktop['total']}"
            )
                ->description(__(':pct% enabled • :pending not enabled', [
                    'pct' => $desktop['pct'],
                    'pending' => $desktop['not_enabled'],
                ]) . ($stats['exempt_by_status_desktop'] > 0 ? ' (+' . $stats['exempt_by_status_desktop'] . ' ' . __('exempt') . ')' : ''))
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
