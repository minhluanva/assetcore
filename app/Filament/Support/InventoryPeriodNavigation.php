<?php

namespace App\Filament\Support;

use App\Filament\Resources\WarehouseInboundResource;
use App\Models\WarehouseInbound;
use App\Models\WarehouseOutbound;
use Carbon\Carbon;

class InventoryPeriodNavigation
{
    /**
     * @return array<string, list<string>>
     */
    public static function monthsByYear(): array
    {
        $inboundMonths = WarehouseInbound::query()
            ->select('warehouse_month')
            ->distinct()
            ->whereNotNull('warehouse_month')
            ->pluck('warehouse_month');

        $outboundMonths = WarehouseOutbound::query()
            ->select('outbound_month')
            ->distinct()
            ->whereNotNull('outbound_month')
            ->pluck('outbound_month');

        $months = $inboundMonths
            ->merge($outboundMonths)
            ->unique()
            ->sortByDesc(function (string $month): int {
                if (preg_match('/^(\d{2})\/(\d{4})$/', $month, $matches)) {
                    return ((int) $matches[2] * 100) + (int) $matches[1];
                }

                return 0;
            })
            ->values()
            ->all();

        $monthsByYear = [];

        foreach ($months as $month) {
            if (preg_match('/^(\d{2})\/(\d{4})$/', $month, $matches)) {
                $year = $matches[2];
                $monthsByYear[$year][] = $month;
            }
        }

        return $monthsByYear;
    }

    public static function rawPeriod(?string $period = null): ?string
    {
        if ($period !== null) {
            return $period === '' ? null : $period;
        }

        $fromRequest = request()->query('period') ?? request()->query('activeTab');

        return filled($fromRequest) ? (string) $fromRequest : null;
    }

    public static function selectedPeriod(?string $period = null): ?string
    {
        $raw = static::rawPeriod($period);

        if (blank($raw) || $raw === 'years') {
            return null;
        }

        return $raw;
    }

    public static function isYearPicker(?string $period = null): bool
    {
        return static::rawPeriod($period) === 'years';
    }

    public static function isYearListView(?string $period = null): bool
    {
        return static::isYearPicker($period) || blank(static::selectedPeriod($period));
    }

    public static function url(?string $period = null): string
    {
        try {
            $base = WarehouseInboundResource::getUrl('index');
        } catch (\Throwable $e) {
            $base = '/admin/warehouse-inbounds';
        }

        if ($period === null) {
            return $base;
        }

        return $base . '?' . http_build_query(['period' => $period]);
    }

    public static function asOfCarbon(?string $period = null): Carbon
    {
        $selected = static::selectedPeriod($period);

        if (blank($selected)) {
            return now()->endOfDay();
        }

        if (str_starts_with($selected, 'year_')) {
            $year = (int) substr($selected, 5);

            return Carbon::createFromDate($year, 12, 31)->endOfDay();
        }

        if (preg_match('/^(\d{2})\/(\d{4})$/', $selected, $matches)) {
            return Carbon::createFromDate((int) $matches[2], (int) $matches[1], 1)
                ->endOfMonth()
                ->endOfDay();
        }

        return now()->endOfDay();
    }

    public static function asOfDateString(?string $period = null): string
    {
        return static::asOfCarbon($period)->toDateString();
    }

    public static function subtitle(?string $period = null): string
    {
        $asOf = static::asOfCarbon($period);
        $selected = static::selectedPeriod($period);

        if (blank($selected)) {
            return __('Current stock as of :date', ['date' => $asOf->format('d/m/Y')]);
        }

        if (str_starts_with($selected, 'year_')) {
            return __('Stock balance at end of year :year', ['year' => substr($selected, 5)]);
        }

        if (preg_match('/^(\d{2})\/(\d{4})$/', $selected, $matches)) {
            return __('Stock balance at end of :month/:year', [
                'month' => $matches[1],
                'year' => $matches[2],
            ]);
        }

        return __('Current stock as of :date', ['date' => $asOf->format('d/m/Y')]);
    }

    /**
     * @return list<array{key: string, label: string, url: string, active: bool, badge: int|null}>
     */
    public static function tabs(?string $period = null): array
    {
        $monthsByYear = static::monthsByYear();

        if ($monthsByYear === []) {
            return [];
        }

        if (static::isYearListView($period)) {
            return static::yearTabs($monthsByYear, static::selectedPeriod($period));
        }

        $selectedPeriod = static::selectedPeriod($period);

        if ($selectedPeriod === null) {
            return static::yearTabs($monthsByYear, null);
        }

        $viewYear = static::resolveYear($selectedPeriod);

        if ($viewYear === null) {
            return static::yearTabs($monthsByYear, $selectedPeriod);
        }

        return static::monthTabs($monthsByYear, $viewYear, $selectedPeriod);
    }

    /**
     * @param  array<string, list<string>>  $monthsByYear
     * @return list<array{key: string, label: string, url: string, active: bool, badge: int|null}>
     */
    protected static function yearTabs(array $monthsByYear, ?string $activePeriod): array
    {
        $tabs = [];

        foreach ($monthsByYear as $year => $yearMonths) {
            $yearKey = "year_{$year}";
            $tabs[] = [
                'key' => $yearKey,
                'label' => __('Year :year', ['year' => $year]),
                'url' => static::url($yearKey),
                'active' => $activePeriod === $yearKey,
                'badge' => static::calculatePeriodStockBadge($yearKey),
            ];
        }

        return $tabs;
    }

    /**
     * @param  array<string, list<string>>  $monthsByYear
     * @return list<array{key: string, label: string, url: string, active: bool, badge: int|null}>
     */
    protected static function monthTabs(array $monthsByYear, string $viewYear, string $selectedPeriod): array
    {
        $yearKey = "year_{$viewYear}";

        $tabs = [
            [
                'key' => 'years',
                'label' => __('← Year'),
                'url' => static::url('years'),
                'active' => false,
                'badge' => null,
            ],
            [
                'key' => $yearKey,
                'label' => __('All :year', ['year' => $viewYear]),
                'url' => static::url($yearKey),
                'active' => $selectedPeriod === $yearKey,
                'badge' => static::calculatePeriodStockBadge($yearKey),
            ],
        ];

        foreach ($monthsByYear[$viewYear] ?? [] as $month) {
            $tabs[] = [
                'key' => $month,
                'label' => static::formatMonthLabel($month),
                'url' => static::url($month),
                'active' => $selectedPeriod === $month,
                'badge' => static::calculatePeriodStockBadge($month),
            ];
        }

        return $tabs;
    }

    public static function calculatePeriodStockBadge(?string $period): int
    {
        $asOfDate = static::asOfDateString($period);

        $inboundSummary = WarehouseInbound::query()
            ->selectRaw('peripheral_type_id, material_id, SUM(quantity) as total_in')
            ->whereDate('warehouse_date', '<=', $asOfDate)
            ->groupBy('peripheral_type_id', 'material_id');

        $outboundSummary = WarehouseOutbound::active()
            ->selectRaw('wo.peripheral_type_id, COALESCE(wo.material_id, wi.material_id) as material_id, SUM(wo.quantity) as total_out')
            ->from('warehouse_outbound as wo')
            ->leftJoin('warehouse_inbound as wi', 'wo.inbound_id', '=', 'wi.id')
            ->whereDate('wo.outbound_date', '<=', $asOfDate)
            ->groupBy('wo.peripheral_type_id', \DB::raw('COALESCE(wo.material_id, wi.material_id)'));

        $rows = WarehouseInbound::query()
            ->fromSub($inboundSummary, 'in_sub')
            ->leftJoinSub($outboundSummary, 'out_sub', function ($join) {
                $join->on('in_sub.peripheral_type_id', '=', 'out_sub.peripheral_type_id')
                    ->on(\DB::raw('COALESCE(in_sub.material_id, 0)'), '=', \DB::raw('COALESCE(out_sub.material_id, 0)'));
            })
            ->selectRaw('GREATEST(0, in_sub.total_in - COALESCE(out_sub.total_out, 0)) as avail')
            ->get();

        return (int) $rows->sum('avail');
    }

    protected static function resolveYear(string $period): ?string
    {
        if (str_starts_with($period, 'year_')) {
            return substr($period, 5);
        }

        if (preg_match('/^\d{2}\/(\d{4})$/', $period, $matches)) {
            return $matches[1];
        }

        return null;
    }

    public static function formatMonthLabel(string $month): string
    {
        if (preg_match('/^(\d{2})\/(\d{4})$/', $month, $matches)) {
            return __('M:month/:year', [
                'month' => (int) $matches[1],
                'year' => $matches[2],
            ]);
        }

        return $month;
    }
}
