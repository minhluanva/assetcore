<?php

namespace App\Filament\Support;

use App\Filament\Resources\WarehouseOutboundResource;
use App\Models\WarehouseOutbound;

class StockOutPeriodNavigation
{
    /**
     * @return array<string, list<string>>
     */
    public static function monthsByYear(): array
    {
        $months = WarehouseOutbound::query()
            ->select('outbound_month')
            ->distinct()
            ->whereNotNull('outbound_month')
            ->orderByRaw('CAST(SUBSTRING_INDEX(outbound_month, "/", -1) AS UNSIGNED) DESC, CAST(SUBSTRING_INDEX(outbound_month, "/", 1) AS UNSIGNED) DESC')
            ->pluck('outbound_month')
            ->filter()
            ->toArray();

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
        $base = WarehouseOutboundResource::getUrl('index');

        if ($period === null) {
            return $base;
        }

        return $base . '?' . http_build_query(['period' => $period]);
    }

    public static function defaultPeriod(): ?string
    {
        $monthsByYear = static::monthsByYear();

        if ($monthsByYear === []) {
            return null;
        }

        $year = array_key_first($monthsByYear);

        return "year_{$year}";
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
                'badge' => WarehouseOutbound::query()
                    ->where('outbound_month', 'like', "%/{$year}")
                    ->count(),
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
        $tabs = [
            [
                'key' => 'years',
                'label' => __('← Year'),
                'url' => static::url('years'),
                'active' => false,
                'badge' => null,
            ],
            [
                'key' => "year_{$viewYear}",
                'label' => __('All :year', ['year' => $viewYear]),
                'url' => static::url("year_{$viewYear}"),
                'active' => $selectedPeriod === "year_{$viewYear}",
                'badge' => null,
            ],
        ];

        foreach ($monthsByYear[$viewYear] ?? [] as $month) {
            $tabs[] = [
                'key' => $month,
                'label' => static::formatMonthLabel($month),
                'url' => static::url($month),
                'active' => $selectedPeriod === $month,
                'badge' => null,
            ];
        }

        return $tabs;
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
            $monthNum = (int) $matches[1];
            $year = $matches[2];

            return __('M:month/:year', ['month' => $monthNum, 'year' => $year]);
        }

        return $month;
    }

    public static function applyPeriodFilter(\Illuminate\Database\Eloquent\Builder $query, ?string $period = null): \Illuminate\Database\Eloquent\Builder
    {
        $selected = static::selectedPeriod($period);

        if (blank($selected)) {
            return $query;
        }

        if (str_starts_with($selected, 'year_')) {
            $year = substr($selected, 5);

            return $query->where('outbound_month', 'like', "%/{$year}");
        }

        if (preg_match('/^\d{2}\/\d{4}$/', $selected)) {
            return $query->where('outbound_month', $selected);
        }

        return $query;
    }
}
