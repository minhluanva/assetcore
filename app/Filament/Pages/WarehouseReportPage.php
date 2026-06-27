<?php

namespace App\Filament\Pages;

use App\Models\WarehouseOutbound;
use App\Services\WarehouseService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;

class WarehouseReportPage extends Page
{
    use HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    
    public static function getNavigationGroup(): ?string
    {
        return __('Warehouse Management');
    }

    protected static bool $shouldRegisterNavigation = true;

    public static function getNavigationLabel(): string
    {
        return __('Warehouse Report');
    }

    public function getHeading(): string
    {
        return __('Warehouse Report');
    }

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.warehouse-report-page';

    public ?string $month = null;
    public ?string $department = null;
    public array $reportData = [];
    public array $allDepartments = [];
    public array $allMonths = [];
    public array $topDepartments = [];
    public array $fastMovingItems = [];

    public function mount(): void
    {
        // Lấy danh sách tháng distinct, sort chronological desc
        $this->allMonths = WarehouseOutbound::distinct('outbound_month')
            ->pluck('outbound_month')
            ->sortByDesc(fn($m) => Carbon::createFromFormat('m/Y', $m)->timestamp)
            ->values()
            ->toArray();

        // Lấy danh sách bộ phận distinct, sort alphabetical
        $this->allDepartments = WarehouseOutbound::distinct('department')
            ->pluck('department')
            ->sort()
            ->values()
            ->toArray();

        // Mặc định: tháng hiện tại
        $currentMonth = now()->format('m/Y');
        $this->month = in_array($currentMonth, $this->allMonths) ? $currentMonth : ($this->allMonths[0] ?? null);

        $this->department = 'all';

        $this->loadReport();
        $this->loadAnalytics();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('month')
                    ->label(__('Month'))
                    ->options(array_combine($this->allMonths, $this->allMonths))
                    ->placeholder(count($this->allMonths) ? null : __('No months available'))
                    ->live()
                    ->afterStateUpdated(fn() => $this->loadReport())
                    ->helperText(__('You can select any month (e.g. January) to view or export that month\'s report.')),

                Forms\Components\Select::make('department')
                    ->label(__('Department (optional)'))
                    ->options(array_merge(['all' => __('All')], array_combine($this->allDepartments, $this->allDepartments)))
                    ->default('all')
                    ->placeholder(count($this->allDepartments) ? null : __('No departments'))
                    ->live()
                    ->afterStateUpdated(fn() => $this->loadReport()),
            ])
            ->columns(2);
    }

    public function loadAnalytics(): void
    {
        $suggestionService = new \App\Services\InventorySuggestionService();
        $this->topDepartments = $suggestionService->getTopDepartments(5)->toArray();
        $this->fastMovingItems = $suggestionService->getFastMovingItems(10)->toArray();
    }

    public function loadReport(): void
    {
        if (!$this->month) {
            $this->reportData = [];
            return;
        }

        $warehouseService = new WarehouseService();
        $departmentFilter = $this->department === 'all' ? null : $this->department;

        try {
            $this->reportData = $warehouseService->getOutboundCostByDepartmentMonth(
                $this->month,
                $departmentFilter
            );
        } catch (\Exception $e) {
            $this->reportData = [];
        }
    }
}
