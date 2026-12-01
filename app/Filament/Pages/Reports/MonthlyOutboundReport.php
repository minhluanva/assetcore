<?php

namespace App\Filament\Pages\Reports;

use App\Models\WarehouseOutbound;
use App\Models\Assignment;
use App\Models\PeripheralType;
use App\Exports\MonthlyOutboundReportExport;
use App\Filament\Pages\Reports\Tables\ConsumablesTable;
use App\Filament\Pages\Reports\Tables\AssetsTable;
use Filament\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Barryvdh\DomPDF\Facade\Pdf;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;

class MonthlyOutboundReport extends Page implements HasForms, HasTable
{
    use HasPageShield;
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';
    
    public static function getNavigationGroup(): ?string
    {
        return __('Reports');
    }
    
    protected static ?string $navigationLabel = 'Monthly Outbound Report';

    public static function getNavigationLabel(): string
    {
        return __('Monthly Outbound Report');
    }

    public function getTitle(): string | \Illuminate\Contracts\Support\Htmlable
    {
        return __('Monthly Outbound Report');
    }

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.reports.monthly-outbound-report';

    public array $reportFilters = [
        'selectedMonth' => null,
        'selectedFactory' => null,
        'selectedUser' => null,
        'selectedDepartment' => null,
    ];
    public array $availableMonths = [];

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportExcel')
                ->label(__('Export Excel'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn() => $this->reportFilters['selectedMonth'] ?? null)
                ->action(function () {
                    $reportData = $this->prepareReportData();
                    
                    $export = new MonthlyOutboundReportExport(
                        $this->reportFilters['selectedMonth'] ?? '',
                        $reportData['consumables'],
                        $reportData['assets']
                    );
                    
                    $filename = 'bao_cao_xuat_kho_thang_' . str_replace('/', '_', $this->reportFilters['selectedMonth'] ?? '') . '_' . date('Y-m-d_His') . '.xlsx';
                    return Excel::download($export, $filename);
                }),

            Action::make('exportPdf')
                ->label(__('Export PDF'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->visible(fn() => $this->reportFilters['selectedMonth'] ?? null)
                ->action(function () {
                    $selectedMonth = $this->reportFilters['selectedMonth'] ?? '';
                    $filename = 'bao_cao_xuat_kho_thang_' . str_replace('/', '_', $selectedMonth) . '_' . date('Y-m-d_His') . '.pdf';
                    
                    $reportData = $this->prepareReportData();
                    
                    $pdf = Pdf::loadView('filament.pages.reports.monthly-outbound-report-pdf', [
                        'selectedMonth' => $selectedMonth,
                        'reportData' => $reportData['consumables'],
                        'assetAssignmentsData' => $reportData['assets'],
                    ])->setPaper('a4', 'portrait');

                    return response()->streamDownload(function () use ($pdf) {
                        echo $pdf->output();
                    }, $filename);
                }),
        ];
    }

    protected function prepareReportData(): array
    {
        // Get data from queries
        $consumables = $this->getConsumablesTableQuery()->get();
        $assets = $this->getAssetsTableQuery()->get();
        
        // Convert to grouped format for export
        $consumablesGrouped = [];
        foreach ($consumables as $item) {
            $key = ($item->peripheralType->peripherals_type ?? 'N/A') . ' - ' . ($item->inbound->model->name ?? 'N/A');
            if (!isset($consumablesGrouped[$key])) {
                $consumablesGrouped[$key] = [
                    'type' => $item->peripheralType->peripherals_type ?? 'N/A',
                    'model' => $item->inbound->model->name ?? 'N/A',
                    'total_quantity' => 0,
                    'total_cost' => 0,
                ];
            }
            $consumablesGrouped[$key]['total_quantity'] += $item->quantity;
            $consumablesGrouped[$key]['total_cost'] += $item->quantity * $item->unit_price;
        }

        $assetsGrouped = [];
        foreach ($assets as $item) {
            $asset = $item->asset;
            if (!$asset) continue;
            $brandName = $asset->model->brand->name ?? 'N/A';
            $modelName = $asset->model->name ?? 'N/A';
            $key = ($asset->asset_type ?? 'N/A') . ' - ' . $brandName . ' ' . $modelName;
            if (!isset($assetsGrouped[$key])) {
                $assetsGrouped[$key] = [
                    'type' => $asset->asset_type ?? 'N/A',
                    'brand' => $brandName,
                    'model' => $modelName,
                    'total_count' => 0,
                ];
            }
            $assetsGrouped[$key]['total_count']++;
        }

        return [
            'consumables' => $consumablesGrouped,
            'assets' => $assetsGrouped,
        ];
    }

    public function mount(): void
    {
        // Lấy danh sách tháng có dữ liệu từ cả WarehouseOutbound và Assignment
        $outboundMonths = WarehouseOutbound::query()
            ->select('outbound_month')
            ->distinct()
            ->whereNotNull('outbound_month')
            ->pluck('outbound_month')
            ->filter()
            ->toArray();

        $assignmentMonths = Assignment::query()
            ->selectRaw("DATE_FORMAT(start_date, '%m/%Y') as month")
            ->distinct()
            ->whereNotNull('start_date')
            ->pluck('month')
            ->filter()
            ->toArray();

        // Merge và sort
        $this->availableMonths = array_unique(array_merge($outboundMonths, $assignmentMonths));
        usort($this->availableMonths, function($a, $b) {
            $aParts = explode('/', $a);
            $bParts = explode('/', $b);
            if ($aParts[1] != $bParts[1]) {
                return $bParts[1] <=> $aParts[1]; // Year desc
            }
            return $bParts[0] <=> $aParts[0]; // Month desc
        });

        // Mặc định chọn tháng hiện tại hoặc tháng mới nhất
        $currentMonth = now()->format('m/Y');
        $this->reportFilters['selectedMonth'] = in_array($currentMonth, $this->availableMonths) 
            ? $currentMonth 
            : ($this->availableMonths[0] ?? null);

        $this->form->fill($this->reportFilters);
    }

    protected function getAvailableUsers(): array
    {
        // Lấy users từ WarehouseOutbound và Assignment
        $outboundUsers = WarehouseOutbound::query()
            ->join('users', 'warehouse_outbound.user_id', '=', 'users.id')
            ->select('users.id', 'users.manv', 'users.name', 'users.department')
            ->distinct()
            ->get();

        $assignmentUsers = Assignment::query()
            ->join('users', 'assignments.employee_id', '=', 'users.manv')
            ->select('users.id', 'users.manv', 'users.name', 'users.department')
            ->distinct()
            ->get();

        $allUsers = $outboundUsers->merge($assignmentUsers)->unique('id');
        
        return $allUsers->mapWithKeys(function ($user) {
            return [$user->id => "{$user->manv} - {$user->name} ({$user->department})"];
        })->toArray();
    }

    protected function getAvailableDepartments(): array
    {
        $outboundUsers = WarehouseOutbound::query()
            ->join('users', 'warehouse_outbound.user_id', '=', 'users.id')
            ->select('users.department')
            ->distinct()
            ->whereNotNull('users.department')
            ->pluck('users.department');

        $assignmentUsers = Assignment::query()
            ->join('users', 'assignments.employee_id', '=', 'users.manv')
            ->select('users.department')
            ->distinct()
            ->whereNotNull('users.department')
            ->pluck('users.department');

        $departments = $outboundUsers->merge($assignmentUsers)->unique()->sort()->values();
        
        return $departments->mapWithKeys(function ($dept) {
            return [$dept => $dept];
        })->toArray();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(4)
                    ->schema([
                        Forms\Components\Select::make('selectedMonth')
                            ->label(__('Select Month'))
                            ->options(array_combine($this->availableMonths, $this->availableMonths))
                            ->placeholder(__('Select Month'))
                            ->required()
                            ->live()
                            ->searchable(),

                        Forms\Components\Select::make('selectedFactory')
                            ->label(__('Factory / Location'))
                            ->options(fn() => \App\Models\DeviceLocation::getSelectOptions())
                            ->placeholder(__('All Factories'))
                            ->live()
                            ->searchable()
                            ->nullable(),

                        Forms\Components\Select::make('selectedUser')
                            ->label(__('Filter by User'))
                            ->options(fn() => $this->getAvailableUsers())
                            ->placeholder(__('All users'))   
                            ->live()
                            ->searchable()
                            ->nullable(),

                        Forms\Components\Select::make('selectedDepartment')
                            ->label(__('Filter by Department'))
                            ->options(fn() => $this->getAvailableDepartments())
                            ->placeholder(__('All departments'))             
                            ->live()
                            ->searchable()
                            ->nullable(),
                    ]),
            ])
            ->statePath('reportFilters');
    }

    public function getConsumablesTableQuery(): Builder
    {
        $selectedMonth = $this->reportFilters['selectedMonth'] ?? null;
        $selectedFactory = $this->reportFilters['selectedFactory'] ?? null;
        $selectedUser = $this->reportFilters['selectedUser'] ?? null;
        $selectedDepartment = $this->reportFilters['selectedDepartment'] ?? null;

        if (!$selectedMonth) {
            return WarehouseOutbound::query()->whereRaw('1 = 0');
        }

        $query = WarehouseOutbound::query()
            ->with(['peripheralType', 'inbound.model', 'user'])
            ->where('outbound_month', $selectedMonth);

        if ($selectedFactory) {
            $query->whereHas('user', fn ($u) => $u->where('factory_id', (int) $selectedFactory));
        }
        if ($selectedUser) {
            $query->where('user_id', $selectedUser);
        }
        if ($selectedDepartment) {
            $query->where('department', $selectedDepartment);
        }

        return $query;
    }

    public function getAssetsTableQuery(): Builder
    {
        $selectedMonth = $this->reportFilters['selectedMonth'] ?? null;
        $selectedFactory = $this->reportFilters['selectedFactory'] ?? null;
        $selectedUser = $this->reportFilters['selectedUser'] ?? null;
        $selectedDepartment = $this->reportFilters['selectedDepartment'] ?? null;

        if (!$selectedMonth || !is_string($selectedMonth) || !preg_match('/^\d{1,2}\/\d{4}$/', $selectedMonth)) {
            return Assignment::query()->whereRaw('1 = 0');
        }

        $query = Assignment::query()
            ->with(['asset.factory', 'asset.model.brand', 'asset.hardware', 'user', 'status'])
            ->whereRaw("DATE_FORMAT(start_date, '%m/%Y') = ?", [$selectedMonth]);

        if ($selectedFactory) {
            $query->whereHas('asset', fn ($a) => $a->where('factory_id', (int) $selectedFactory));
        }
        if ($selectedUser) {
            $user = \App\Models\User::find($selectedUser);
            if ($user) {
                $query->where('employee_id', $user->manv);
            }
        }
        if ($selectedDepartment) {
            $query->where(function ($q) use ($selectedDepartment) {
                $q->whereHas('user', fn($uq) => $uq->where('department', $selectedDepartment))
                    ->orWhere('assigned_department', $selectedDepartment);
            });
        }

        return $query;
    }

    public function table(Table $table): Table
    {
        return ConsumablesTable::make($table, $this->reportFilters['selectedMonth'] ?? null, $this->reportFilters['selectedUser'] ?? null, $this->reportFilters['selectedDepartment'] ?? null);
    }

    public function consumablesTable(Table $table): Table
    {
        return ConsumablesTable::make($table, $this->reportFilters['selectedMonth'] ?? null, $this->reportFilters['selectedUser'] ?? null, $this->reportFilters['selectedDepartment'] ?? null);
    }

    public function assetsTable(Table $table): Table
    {
        $factoryId = !empty($this->reportFilters['selectedFactory']) ? (int) $this->reportFilters['selectedFactory'] : null;
        return AssetsTable::make($table, $this->reportFilters['selectedMonth'] ?? null, $this->reportFilters['selectedUser'] ?? null, $this->reportFilters['selectedDepartment'] ?? null, $factoryId);
    }
}

