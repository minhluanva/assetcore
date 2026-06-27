<?php

namespace App\Filament\Pages;

use App\Models\Asset;
use App\Models\Assignment;
use App\Models\Hardware;
use App\Models\HardwareType;
use App\Models\Software;
use App\Models\WarehouseInbound;
use App\Models\WarehouseOutbound;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Cache;

class Dashboard extends Page
{
    
    protected function getHeaderWidgets(): array
    {
        if (str_contains(request()->url(), '/admin')) {
            return [
                \App\Filament\Widgets\AdminOverviewWidget::class,
            ];
        }

        return [
            // App specific header widgets
        ];
    }

    protected function getFooterWidgets(): array
    {
        if (str_contains(request()->url(), '/admin')) {
            return [
                \App\Filament\App\Widgets\StockByCategoryChart::class,
                \App\Filament\App\Widgets\RequestStatusChart::class,
                \App\Filament\App\Widgets\TopDepartmentUsageChart::class,
                \App\Filament\App\Widgets\TopRequestedItemsWidget::class,
            ];
        }

        return [
            \App\Filament\App\Widgets\MyAssetsWidget::class,
            \App\Filament\App\Widgets\MyRecentRequestsWidget::class,
            \App\Filament\App\Widgets\StockByCategoryChart::class,
            \App\Filament\App\Widgets\RequestStatusChart::class,
            \App\Filament\App\Widgets\TopDepartmentUsageChart::class,
            \App\Filament\App\Widgets\TopRequestedItemsWidget::class,
        ];
    }


    public function getHeaderWidgetsColumns(): int | string | array
    {
        return 1;
    }

    public function getFooterWidgetsColumns(): int | string | array
    {
        return [
            'default' => 1,
            'lg' => 2,
        ];
    }


    protected static ?string $navigationIcon = 'heroicon-o-home';

    public static function getNavigationLabel(): string
    {
        return __('Dashboard');
    }

    protected static string $view = 'filament.pages.dashboard';

    public array $filters = [];
    public array $assetStats = [];
    public array $softwareStats = [];
    public array $consumableStats = [];

    public function mount(): void
    {
        $now = now();
        $this->filters['mode']       ??= 'month';
        $this->filters['month']      ??= $now->format('m/Y');
        $this->filters['year']       ??= (int) $now->year;
        $this->filters['department'] ??= 'all';
        $this->loadStats();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('mode')
                    ->label(__('Period'))
                    ->options(['month' => __('By month'), 'year' => __('By year')])
                    ->default('month')
                    ->live()
                    ->afterStateUpdated(fn () => $this->loadStats())
                    ->columnSpan(1),

                Forms\Components\Select::make('month')
                    ->label(__('Month (MM/YYYY)'))
                    ->options(fn () => Cache::remember('dashboard.filter_month_options', 600, fn () => $this->buildMonthFilterOptions()))
                    ->visible(fn (callable $get) => $get('mode') === 'month')
                    ->default(fn () => now()->format('m/Y'))
                    ->live()
                    ->afterStateUpdated(fn () => $this->loadStats()),

                Forms\Components\Select::make('year')
                    ->label(__('Year'))
                    ->options(fn () => Cache::remember('dashboard.filter_year_options', 600, fn () => $this->buildYearFilterOptions()))
                    ->visible(fn (callable $get) => $get('mode') === 'year')
                    ->default(fn () => (int) now()->year)
                    ->live()
                    ->afterStateUpdated(fn () => $this->loadStats()),

                Forms\Components\Select::make('department')
                    ->label(__('Department'))
                    ->options(fn () => Cache::remember('dashboard.filter_department_options', 600, fn () => $this->buildDepartmentFilterOptions()))
                    ->default('all')
                    ->live()
                    ->afterStateUpdated(fn () => $this->loadStats())
                    ->helperText(__('Filters consumables and asset/software usage by department.'))
                    ->columnSpan(1),
            ])
            ->columns(4)
            ->statePath('filters')
            ->live();
    }

    public function loadStats(): void
    {
        $mode             = $this->filters['mode']       ?? 'month';
        $month            = $this->filters['month']      ?? now()->format('m/Y');
        $year             = (int) ($this->filters['year'] ?? now()->year);
        $department       = $this->filters['department'] ?? 'all';
        $departmentFilter = $department === 'all' ? null : $department;

        // Cache statistics for 5 minutes to boost performance
        $cacheKey = "dashboard_stats_{$mode}_{$month}_{$year}_{$department}";
        
        $stats = \Illuminate\Support\Facades\Cache::remember($cacheKey, 300, function () use ($departmentFilter, $mode, $month, $year) {
            return [
                'assetStats' => $this->buildAssetStats($departmentFilter),
                'softwareStats' => $this->buildSoftwareStats($departmentFilter),
                'consumableStats' => $this->buildConsumableStats($mode, $month, $year, $departmentFilter),
            ];
        });

        $this->assetStats = $stats['assetStats'];
        $this->softwareStats = $stats['softwareStats'];
        $this->consumableStats = $stats['consumableStats'];
    }

    protected function buildAssetStats(?string $department): array
    {
        $totalAssets = Asset::count();

        // High-level type (Hardware / Software)
        $byTypeRaw = Asset::query()
            ->selectRaw('asset_type, COUNT(*) as qty')
            ->groupBy('asset_type')
            ->pluck('qty', 'asset_type')
            ->toArray();
        arsort($byTypeRaw);

        // Hardware details by hardware type counts
        $byHardwareTypeRaw = Hardware::query()
            ->selectRaw('hardware_type as type_id, COUNT(*) as qty')
            ->groupBy('hardware_type')
            ->orderByDesc('qty')
            ->pluck('qty', 'type_id')
            ->toArray();

        // Map IDs to translated names using the model
        $hwTypeNames = HardwareType::whereIn('id', array_keys($byHardwareTypeRaw))
            ->get()
            ->pluck('hardware_type', 'id');

        $byHardwareType = [];
        foreach ($byHardwareTypeRaw as $id => $qty) {
            $name = $hwTypeNames[$id] ?? __('Unknown');
            $byHardwareType[$name] = $qty;
        }

        // Assignments by department - OPTIMIZED: Use SQL groupBy
        $byDept = Assignment::query()
            ->join('users', 'assignments.employee_id', '=', 'users.id_num')
            ->selectRaw('users.department, COUNT(DISTINCT asset_id) as qty')
            ->when($department, fn ($q) => $q->where('users.department', $department))
            ->groupBy('users.department')
            ->orderByDesc('qty')
            ->take(8)
            ->pluck('qty', 'department')
            ->toArray();

        return [
            'total'            => $totalAssets,
            'by_type'          => $byTypeRaw,
            'by_hardware_type' => $byHardwareType,
            'by_department'    => $byDept,
        ];
    }

    protected function buildSoftwareStats(?string $department): array
    {
        $totalSoftware = Software::count();

        $byLicenseTypeRaw = Software::query()
            ->selectRaw('license_type as type_id, COUNT(*) as qty')
            ->groupBy('license_type')
            ->pluck('qty', 'type_id')
            ->toArray();
        arsort($byLicenseTypeRaw);

        $licenseTypeNames = \App\Models\LicenseType::whereIn('id', array_keys($byLicenseTypeRaw))
            ->get()
            ->pluck('license_type', 'id');

        $byLicenseType = [];
        foreach ($byLicenseTypeRaw as $id => $qty) {
            $name = $licenseTypeNames[$id] ?? __('Unknown');
            $byLicenseType[$name] = $qty;
        }

        // TOP departments for software - OPTIMIZED: Use SQL groupBy
        $byDept = Assignment::query()
            ->join('assets', 'assignments.asset_id', '=', 'assets.id')
            ->join('users', 'assignments.employee_id', '=', 'users.id_num')
            ->where('assets.asset_type', 'software')
            ->selectRaw('users.department, COUNT(DISTINCT asset_id) as qty')
            ->when($department, fn ($q) => $q->where('users.department', $department))
            ->groupBy('users.department')
            ->orderByDesc('qty')
            ->take(8)
            ->pluck('qty', 'department')
            ->toArray();

        return [
            'total'            => $totalSoftware,
            'by_license_type'  => $byLicenseType,
            'by_department'    => $byDept,
        ];
    }

    protected function buildConsumableStats(string $mode, string $month, int $year, ?string $department): array
    {
        if ($mode === 'month') {
            $periodLabel   = $month;
            $inboundQuery  = WarehouseInbound::query()->where('warehouse_month', $month);
            $outboundQuery = WarehouseOutbound::active()->where('outbound_month', $month);
        } else {
            $periodLabel   = (string) $year;
            $inboundQuery  = WarehouseInbound::query()->whereYear('warehouse_date', $year);
            $outboundQuery = WarehouseOutbound::active()->whereYear('outbound_date', $year);
        }
        if ($department) {
            $outboundQuery->where('department', $department);
        }

        $totalIn  = (int) $inboundQuery->sum('quantity');
        $totalOut = (int) $outboundQuery->sum('quantity');

        $currentStock = max(
            0,
            (int) WarehouseInbound::sum('quantity')
            - (int) WarehouseOutbound::active()->sum('quantity')
        );

        $usageByDept = (clone $outboundQuery)
            ->selectRaw('department, SUM(quantity) as qty')
            ->groupBy('department')
            ->orderByDesc('qty')
            ->limit(8)
            ->pluck('qty', 'department')
            ->toArray();

        $monthlyBreakdown = [];
        if ($mode === 'year') {
            // OPTIMIZED: Fetch all months in one go
            $allInbounds = WarehouseInbound::query()
                ->where('warehouse_month', 'like', "%/$year")
                ->selectRaw('warehouse_month, SUM(quantity) as total_qty')
                ->groupBy('warehouse_month')
                ->pluck('total_qty', 'warehouse_month')
                ->toArray();

            $allOutbounds = WarehouseOutbound::active()
                ->where('outbound_month', 'like', "%/$year")
                ->selectRaw('outbound_month, SUM(quantity) as total_qty')
                ->groupBy('outbound_month')
                ->pluck('total_qty', 'outbound_month')
                ->toArray();

            $runningStock = 0;
            for ($m = 1; $m <= 12; $m++) {
                $label = sprintf('%02d/%d', $m, $year);
                $inForMonth  = (int) ($allInbounds[$label] ?? 0);
                $outForMonth = (int) ($allOutbounds[$label] ?? 0);
                
                $runningStock += ($inForMonth - $outForMonth);
                $monthlyBreakdown[] = [
                    'label'   => $label,
                    'in'      => $inForMonth,
                    'out'     => $outForMonth,
                    'closing' => max(0, $runningStock),
                ];
            }
        }

        return [
            'period_label'         => $periodLabel,
            'total_in'             => $totalIn,
            'total_out'            => $totalOut,
            'current_stock'        => $currentStock,
            'usage_by_department'  => $usageByDept,
            'monthly_breakdown'    => $monthlyBreakdown,
        ];
    }

    protected function buildMonthFilterOptions(): array
    {
        $inbound = WarehouseInbound::query()
            ->select('warehouse_month')->whereNotNull('warehouse_month')
            ->distinct()->pluck('warehouse_month');
        $outbound = WarehouseOutbound::query()
            ->select('outbound_month')->whereNotNull('outbound_month')
            ->distinct()->pluck('outbound_month');

        return $inbound->merge($outbound)->unique()
            ->sortByDesc(function ($m) {
                [$mm, $yy] = explode('/', $m) + [null, null];

                return (int) ($yy ?? 0) * 100 + (int) ($mm ?? 0);
            })
            ->values()->mapWithKeys(fn ($m) => [$m => $m])->all();
    }

    protected function buildYearFilterOptions(): array
    {
        $inboundYears = WarehouseInbound::query()
            ->whereNotNull('warehouse_month')
            ->selectRaw("CAST(SUBSTRING_INDEX(warehouse_month, '/', -1) AS UNSIGNED) as year_value")
            ->distinct()
            ->pluck('year_value');

        $outboundYears = WarehouseOutbound::query()
            ->whereNotNull('outbound_month')
            ->selectRaw("CAST(SUBSTRING_INDEX(outbound_month, '/', -1) AS UNSIGNED) as year_value")
            ->distinct()
            ->pluck('year_value');

        return $inboundYears->merge($outboundYears)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->mapWithKeys(fn ($y) => [$y => (string) $y])->all();
    }

    protected function buildDepartmentFilterOptions(): array
    {
        $departments = WarehouseOutbound::query()
            ->select('department')->whereNotNull('department')
            ->distinct()->pluck('department')->sort()->values()->all();
        $options = ['all' => __('All')];
        foreach ($departments as $dept) {
            $options[$dept] = $dept;
        }

        return $options;
    }

    /**
     * Helper to translate a JSON-encoded string from Spatie Translatable
     * or return the string as-is if it's not JSON.
     */
    protected function translateLabel(?string $label): string
    {
        if (!$label) {
            return '';
        }

        $decoded = json_decode($label, true);

        if (is_array($decoded)) {
            $locale = app()->getLocale();
            return $decoded[$locale] ?? $decoded['en'] ?? array_values($decoded)[0] ?: '';
        }

        return $label;
    }
}