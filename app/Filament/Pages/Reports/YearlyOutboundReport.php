<?php

namespace App\Filament\Pages\Reports;

use App\Models\WarehouseOutbound;
use App\Models\Assignment;
use App\Exports\YearlyOutboundReportExport;
use Filament\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Actions\Action;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;

class YearlyOutboundReport extends Page implements HasForms
{
    use HasPageShield;
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    
    public static function getNavigationGroup(): ?string
    {
        return __('Reports');
    }
    
    protected static ?string $navigationLabel = 'Yearly Outbound Report';

    public static function getNavigationLabel(): string
    {
        return __('Yearly Outbound Report');
    }

    public function getTitle(): string | \Illuminate\Contracts\Support\Htmlable
    {
        return __('Yearly Outbound Report');
    }

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.reports.yearly-outbound-report';

    public ?string $selectedYear = null;
    public array $reportData = [];
    public array $assetAssignmentsData = [];
    public array $availableYears = [];

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportExcel')
                ->label(__('Export Excel'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn() => !empty($this->reportData) || !empty($this->assetAssignmentsData))
                ->action(function () {
                    $export = new YearlyOutboundReportExport(
                        $this->selectedYear ?? '',
                        $this->reportData,
                        $this->assetAssignmentsData
                    );
                    $filename = 'bao_cao_xuat_kho_nam_' . $this->selectedYear . '_' . date('Y-m-d_His') . '.xlsx';
                    return Excel::download($export, $filename);
                }),

            Action::make('exportPdf')
                ->label(__('Export PDF'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->visible(fn() => !empty($this->reportData) || !empty($this->assetAssignmentsData))
                ->action(function () {
                    $filename = 'bao_cao_xuat_kho_nam_' . $this->selectedYear . '_' . date('Y-m-d_His') . '.pdf';
                    
                    $pdf = Pdf::loadView('filament.pages.reports.yearly-outbound-report-pdf', [
                        'selectedYear' => $this->selectedYear,
                        'reportData' => $this->reportData,
                        'assetAssignmentsData' => $this->assetAssignmentsData,
                    ])->setPaper('a4', 'portrait');

                    return response()->streamDownload(function () use ($pdf) {
                        echo $pdf->output();
                    }, $filename);
                }),
        ];
    }

    public function mount(): void
    {
        // Lấy danh sách năm có dữ liệu từ cả WarehouseOutbound và Assignment
        $outboundYears = WarehouseOutbound::query()
            ->selectRaw('SUBSTRING_INDEX(outbound_month, "/", -1) as year')
            ->distinct()
            ->whereNotNull('outbound_month')
            ->pluck('year')
            ->filter()
            ->toArray();

        $assignmentYears = Assignment::query()
            ->selectRaw('YEAR(start_date) as year')
            ->distinct()
            ->whereNotNull('start_date')
            ->pluck('year')
            ->filter()
            ->toArray();

        $years = array_unique(array_merge($outboundYears, $assignmentYears));
        rsort($years);
        $this->availableYears = array_combine($years, $years);

        // Mặc định chọn năm hiện tại hoặc năm mới nhất
        $currentYear = now()->format('Y');
        $this->selectedYear = in_array($currentYear, $years) 
            ? $currentYear 
            : ($years[0] ?? null);

        $this->loadReport();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('selectedYear')
                    ->label(__('Select Year'))
                    ->options($this->availableYears)
                    ->placeholder(__('Select Year'))
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn() => $this->loadReport()),
            ])
            ->statePath('selectedYear');
    }

    public function loadReport(): void
    {
        if (!$this->selectedYear) {
            $this->reportData = [];
            $this->assetAssignmentsData = [];
            return;
        }

        // ===== PHẦN 1: CONSUMABLES MANAGEMENT (Warehouse Outbound) =====
        $outbounds = WarehouseOutbound::query()
            ->with(['peripheralType', 'inbound.model'])
            ->where('outbound_month', 'like', "%/{$this->selectedYear}")
            ->get();

        // Group theo tháng và loại thiết bị
        $grouped = [];
        foreach ($outbounds as $outbound) {
            $month = $outbound->outbound_month;
            $typeName = $outbound->peripheralType->peripherals_type ?? 'N/A';
            $modelName = $outbound->inbound->model->name ?? 'N/A';
            $key = "{$month}_{$typeName}_{$modelName}";

            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'month' => $month,
                    'type' => $typeName,
                    'model' => $modelName,
                    'total_quantity' => 0,
                    'total_cost' => 0,
                ];
            }

            $cost = $outbound->quantity * $outbound->unit_price;
            $grouped[$key]['total_quantity'] += $outbound->quantity;
            $grouped[$key]['total_cost'] += $cost;
        }

        // Group lại theo tháng
        $monthlyData = [];
        foreach ($grouped as $item) {
            $month = $item['month'];
            if (!isset($monthlyData[$month])) {
                $monthlyData[$month] = [
                    'month' => $month,
                    'items' => [],
                    'total_quantity' => 0,
                    'total_cost' => 0,
                ];
            }

            $monthlyData[$month]['items'][] = [
                'type' => $item['type'],
                'model' => $item['model'],
                'quantity' => $item['total_quantity'],
                'cost' => $item['total_cost'],
            ];

            $monthlyData[$month]['total_quantity'] += $item['total_quantity'];
            $monthlyData[$month]['total_cost'] += $item['total_cost'];
        }

        // Sort theo tháng
        krsort($monthlyData);
        $this->reportData = $monthlyData;

        // ===== PHẦN 2: MANAGE ASSETS (Asset Assignments) =====
        $assignments = Assignment::query()
            ->with(['asset.model.brand', 'user', 'status'])
            ->whereYear('start_date', $this->selectedYear)
            ->get();

        // Group theo tháng và loại asset
        $assetGrouped = [];
        foreach ($assignments as $assignment) {
            $asset = $assignment->asset;
            if (!$asset) continue;

            $month = Carbon::parse($assignment->start_date)->format('m/Y');
            $assetType = $asset->asset_type ?? 'N/A';
            $brandName = $asset->model->brand->name ?? 'N/A';
            $modelName = $asset->model->name ?? 'N/A';
            $key = "{$month}_{$assetType}_{$brandName}_{$modelName}";

            if (!isset($assetGrouped[$key])) {
                $assetGrouped[$key] = [
                    'month' => $month,
                    'type' => $assetType,
                    'brand' => $brandName,
                    'model' => $modelName,
                    'total_count' => 0,
                ];
            }

            $assetGrouped[$key]['total_count']++;
        }

        // Group lại theo tháng
        $assetMonthlyData = [];
        foreach ($assetGrouped as $item) {
            $month = $item['month'];
            if (!isset($assetMonthlyData[$month])) {
                $assetMonthlyData[$month] = [
                    'month' => $month,
                    'items' => [],
                    'total_count' => 0,
                ];
            }

            $assetMonthlyData[$month]['items'][] = [
                'type' => $item['type'],
                'brand' => $item['brand'],
                'model' => $item['model'],
                'count' => $item['total_count'],
            ];

            $assetMonthlyData[$month]['total_count'] += $item['total_count'];
        }

        // Sort theo tháng
        krsort($assetMonthlyData);
        $this->assetAssignmentsData = $assetMonthlyData;
    }
}

