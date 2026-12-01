<?php

// app/Filament/App/Resources/WarehouseInboundResource.php
namespace App\Filament\Resources;

use App\Exports\WarehouseInboundMonthlyExport;
use App\Filament\Resources\WarehouseInboundResource\Pages;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Material;
use App\Models\PeripheralType;
use App\Models\WarehouseInbound;
use App\Filament\Resources\WarehouseOutboundResource;
use App\Filament\Support\InventoryPeriodNavigation;
use App\Filament\Support\StockNavigation;
use App\Models\WarehouseOutbound;
use App\Services\WarehouseService;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Maatwebsite\Excel\Facades\Excel;
use App\Services\Excel\MaterialImportTemplateExport;
use Illuminate\Database\Eloquent\Collection;
use Filament\Notifications\Notification;
use App\Services\Excel\MaterialStockTemplateExport;
class WarehouseInboundResource extends Resource
{
    protected static ?string $model = WarehouseInbound::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-library';

    public static function getModelLabel(): string
    {
        return __('Stock In');
    }

    public static function getNavigationGroup(): ?string
    {
        return StockNavigation::MODULE_LABEL;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    protected static ?int $navigationSort = 1;

    /**
     * Format: PNKVT{YYYY}{MM}00{NNN}
     * - NNN: sequence number within the month (based on warehouse_date)
     */
    public static function generateReceiptNumber(Carbon|string|null $warehouseDate = null): string
    {
        $date = $warehouseDate instanceof Carbon
            ? $warehouseDate
            : ($warehouseDate ? Carbon::parse($warehouseDate) : now());

        $prefix = 'PNKVT' . $date->format('Ym'); // e.g. PNKVT20260300

        $last = WarehouseInbound::query()
            ->whereYear('warehouse_date', $date->year)
            ->whereMonth('warehouse_date', $date->month)
            ->where('receipt_number', 'like', $prefix . '%')
            ->orderBy('receipt_number', 'desc')
            ->value('receipt_number');

        $nextNumber = $last
            ? (int) substr($last, strlen($prefix), 3) + 1
            : 1;

        return $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make(__('Warehouse Inbound'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->description(__('Add new stock into warehouse (consumables only).'))
                    ->columns(4)
                    ->schema([
                        Forms\Components\Select::make('peripheral_type_id')
                            ->label(__('Peripheral type'))
                            ->options(fn() => PeripheralType::orderBy('peripherals_type')->pluck('peripherals_type', 'id')->all())
                            ->required(fn(string $operation): bool => $operation !== 'create')
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn(callable $set) => $set('material_id', null))
                            ->visible(fn(string $operation): bool => $operation !== 'create')
                            ->createOptionForm([
                                Forms\Components\TextInput::make('peripherals_type')
                                    ->required()
                                    ->label(__("Peripheral Type")),
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\Select::make('icon')
                                            ->label(__('Icon'))
                                            ->options([
                                                'heroicon-o-beaker' => __('Beaker (Ink)'),
                                                'heroicon-o-bolt' => __('Bolt (Cable)'),
                                                'heroicon-o-cursor-arrow-rays' => __('Cursor (Mouse)'),
                                                'heroicon-o-cpu-chip' => __('CPU (RAM/Hardware)'),
                                                'heroicon-o-server-stack' => __('Server (Drive)'),
                                                'heroicon-o-link' => __('Link (Cable)'),
                                                'heroicon-o-command-line' => __('Keyboard'),
                                                'heroicon-o-device-phone-mobile' => __('Mobile'),
                                                'heroicon-o-computer-desktop' => __('Desktop'),
                                                'heroicon-o-printer' => __('Printer'),
                                                'heroicon-o-question-mark-circle' => __('Other'),
                                            ])
                                            ->searchable(),
                                        Forms\Components\ColorPicker::make('bg_color')
                                            ->label(__('Background Color')),
                                    ]),
                                Forms\Components\TextInput::make('default_lifecycle')
                                    ->label(__('Default Lifecycle (Years)'))
                                    ->numeric()
                                    ->suffix(__('Years'))
                                    ->placeholder('8'),
                            ])
                            ->createOptionUsing(function (array $data): int {
                                $record = PeripheralType::create($data);
                                Notification::make()
                                    ->success()
                                    ->title(__('Peripheral Type Created'))
                                    ->body(__("Successfully selected: :name", ['name' => $record->peripherals_type]))
                                    ->send();
                                return $record->id;
                            })
                            ->editOptionForm([
                                Forms\Components\TextInput::make('peripherals_type')
                                    ->required()
                                    ->label(__("Peripheral Type")),
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\Select::make('icon')
                                            ->label(__('Icon'))
                                            ->options([
                                                'heroicon-o-beaker' => __('Beaker (Ink)'),
                                                'heroicon-o-bolt' => __('Bolt (Cable)'),
                                                'heroicon-o-cursor-arrow-rays' => __('Cursor (Mouse)'),
                                                'heroicon-o-cpu-chip' => __('CPU (RAM/Hardware)'),
                                                'heroicon-o-server-stack' => __('Server (Drive)'),
                                                'heroicon-o-link' => __('Link (Cable)'),
                                                'heroicon-o-command-line' => __('Keyboard'),
                                                'heroicon-o-device-phone-mobile' => __('Mobile'),
                                                'heroicon-o-computer-desktop' => __('Desktop'),
                                                'heroicon-o-printer' => __('Printer'),
                                                'heroicon-o-question-mark-circle' => __('Other'),
                                            ])
                                            ->searchable(),
                                        Forms\Components\ColorPicker::make('bg_color')
                                            ->label(__('Background Color')),
                                    ]),
                                Forms\Components\TextInput::make('default_lifecycle')
                                    ->label(__('Default Lifecycle (Years)'))
                                    ->numeric()
                                    ->suffix(__('Years'))
                                    ->placeholder('8'),
                            ])
                            ->getSelectedRecordUsing(fn($state) => PeripheralType::find($state))
                            ->fillEditOptionActionFormUsing(function (Select $component) {
                                $record = $component->getSelectedRecord();
                                return $record ? array_merge($record->attributesToArray(), ['peripherals_type' => $record->peripherals_type]) : [];
                            })
                            ->updateOptionUsing(function (array $data, Select $component) {
                                $component->getSelectedRecord()?->update($data);
                            })
                            ->columnSpan(['md' => 2]),

                        // Forms\Components\Select::make('model_id')
                        // ->label('Mã Model')
                        // ->options(fn() => \App\Models\ProductModel::pluck('name', 'id'))
                        // ->searchable()
                        // ->preload()
                        // ->placeholder('Chọn model')
                        // ->columnSpan(1)
                        // ->extraAttributes(['class' => 'text-sm']),

                        Forms\Components\TextInput::make('invoice_code')
                            ->label(__('Invoice code'))
                            ->nullable()
                            ->columnSpan(['default' => 1, 'md' => 1]),


                        Forms\Components\TextInput::make('receipt_number')
                            ->label(__('Receipt number'))
                            ->default(fn(Forms\Get $get) => static::generateReceiptNumber($get('warehouse_date')))
                            // ->disabled()
                            ->dehydrated()
                            ->columnSpan(['default' => 1, 'md' => 1]),

                        Forms\Components\Repeater::make('items')
                            ->label(__('Items'))
                            ->visible(fn(string $operation): bool => $operation === 'create')
                            ->minItems(1)
                            ->defaultItems(1)
                            ->columns(4)
                            ->schema([
                                Forms\Components\Select::make('peripheral_type_id')
                                    ->label(__('Peripheral type'))
                                    ->options(fn() => PeripheralType::orderBy('peripherals_type')->pluck('peripherals_type', 'id')->all())
                                    ->required()
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(fn(callable $set) => $set('material_id', null))
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('peripherals_type')
                                            ->required()
                                            ->label(__("Peripheral Type")),
                                        Forms\Components\Grid::make(2)
                                            ->schema([
                                                Forms\Components\Select::make('icon')
                                                    ->label(__('Icon'))
                                                    ->options([
                                                        'heroicon-o-beaker' => __('Beaker (Ink)'),
                                                        'heroicon-o-bolt' => __('Bolt (Cable)'),
                                                        'heroicon-o-cursor-arrow-rays' => __('Cursor (Mouse)'),
                                                        'heroicon-o-cpu-chip' => __('CPU (RAM/Hardware)'),
                                                        'heroicon-o-server-stack' => __('Server (Drive)'),
                                                        'heroicon-o-link' => __('Link (Cable)'),
                                                        'heroicon-o-command-line' => __('Keyboard'),
                                                        'heroicon-o-device-phone-mobile' => __('Mobile'),
                                                        'heroicon-o-computer-desktop' => __('Desktop'),
                                                        'heroicon-o-printer' => __('Printer'),
                                                        'heroicon-o-question-mark-circle' => __('Other'),
                                                    ])
                                                    ->searchable(),
                                                Forms\Components\ColorPicker::make('bg_color')
                                                    ->label(__('Background Color')),
                                            ]),
                                        Forms\Components\TextInput::make('default_lifecycle')
                                            ->label(__('Default Lifecycle (Years)'))
                                            ->numeric()
                                            ->suffix(__('Years'))
                                            ->placeholder('8'),
                                    ])
                                    ->createOptionUsing(function (array $data): int {
                                        $record = PeripheralType::create($data);
                                        Notification::make()
                                            ->success()
                                            ->title(__('Peripheral Type Created'))
                                            ->body(__("Successfully selected: :name", ['name' => $record->peripherals_type]))
                                            ->send();
                                        return $record->id;
                                    })
                                    ->editOptionForm([
                                        Forms\Components\TextInput::make('peripherals_type')
                                            ->required()
                                            ->label(__("Peripheral Type")),
                                        Forms\Components\Grid::make(2)
                                            ->schema([
                                                Forms\Components\Select::make('icon')
                                                    ->label(__('Icon'))
                                                    ->options([
                                                        'heroicon-o-beaker' => __('Beaker (Ink)'),
                                                        'heroicon-o-bolt' => __('Bolt (Cable)'),
                                                        'heroicon-o-cursor-arrow-rays' => __('Cursor (Mouse)'),
                                                        'heroicon-o-cpu-chip' => __('CPU (RAM/Hardware)'),
                                                        'heroicon-o-server-stack' => __('Server (Drive)'),
                                                        'heroicon-o-link' => __('Link (Cable)'),
                                                        'heroicon-o-command-line' => __('Keyboard'),
                                                        'heroicon-o-device-phone-mobile' => __('Mobile'),
                                                        'heroicon-o-computer-desktop' => __('Desktop'),
                                                        'heroicon-o-printer' => __('Printer'),
                                                        'heroicon-o-question-mark-circle' => __('Other'),
                                                    ])
                                                    ->searchable(),
                                                Forms\Components\ColorPicker::make('bg_color')
                                                    ->label(__('Background Color')),
                                            ]),
                                        Forms\Components\TextInput::make('default_lifecycle')
                                            ->label(__('Default Lifecycle (Years)'))
                                            ->numeric()
                                            ->suffix(__('Years'))
                                            ->placeholder('8'),
                                    ])
                                    ->getSelectedRecordUsing(fn($state) => PeripheralType::find($state))
                                    ->fillEditOptionActionFormUsing(function (Select $component) {
                                        $record = $component->getSelectedRecord();
                                        return $record ? array_merge($record->attributesToArray(), ['peripherals_type' => $record->peripherals_type]) : [];
                                    })
                                    ->updateOptionUsing(function (array $data, Select $component) {
                                        $component->getSelectedRecord()?->update($data);
                                    })
                                    ->columnSpan(['md' => 1]),
                                Forms\Components\Select::make('material_id')
                                    ->label(__('Material'))
                                    ->options(function (Forms\Get $get) {
                                        $typeId = $get('peripheral_type_id');
                                        if (!$typeId) {
                                            return [];
                                        }
                                        return Material::query()
                                            ->where('peripheral_type_id', $typeId)
                                            ->orderBy('material_code')
                                            ->get()
                                            ->mapWithKeys(fn($item) => [
                                                $item->id => $item->material_code . ' - ' . $item->material_name,
                                            ])
                                            ->all();
                                    })
                                    ->placeholder(fn(Forms\Get $get) => $get('peripheral_type_id') ? __('Select material') : __('Select peripheral type first'))
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        if (!$state) {
                                            $set('unit', null);
                                            return;
                                        }

                                        $material = Material::find($state);
                                        if ($material) {
                                            $set('unit', $material->unit);
                                        }
                                    })
                                    ->createOptionForm(fn(Forms\Get $get) => [
                                        Forms\Components\Select::make('peripheral_type_id')
                                            ->label(__('Peripheral Type'))
                                            ->options(fn() => PeripheralType::orderBy('peripherals_type')->pluck('peripherals_type', 'id')->all())
                                            ->default($get('peripheral_type_id'))
                                            ->required()
                                            ->searchable(),
                                        Forms\Components\TextInput::make('material_code')
                                            ->label(__('Material Code'))
                                            ->required()
                                            ->maxLength(50)
                                            ->default('IS-')
                                            ->placeholder('IS-...')
                                            ->unique(table: 'materials', column: 'material_code', ignoreRecord: true)
                                            ->helperText(__('Suggested prefix is IS-, or you can edit to any code.')),
                                        Forms\Components\TextInput::make('material_name')
                                            ->label(__('Material Name'))
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('unit')
                                            ->label(__('Unit'))
                                            ->required()
                                            ->maxLength(50),
                                        Forms\Components\Textarea::make('description')
                                            ->label(__('Description'))
                                            ->maxLength(65535)
                                            ->placeholder(__('Optional')),
                                    ])
                                    ->createOptionUsing(function (array $data): int {
                                        $record = Material::create($data);
                                        Notification::make()
                                            ->success()
                                            ->title(__('Material Created'))
                                            ->body(__("Successfully selected: :name", ['name' => $record->material_code . ' - ' . $record->material_name]))
                                            ->send();
                                        return $record->id;
                                    })
                                    ->editOptionForm(fn(Forms\Get $get) => [
                                        Forms\Components\Select::make('peripheral_type_id')
                                            ->label(__('Peripheral Type'))
                                            ->options(fn() => PeripheralType::orderBy('peripherals_type')->pluck('peripherals_type', 'id')->all())
                                            ->required()
                                            ->searchable(),
                                        Forms\Components\TextInput::make('material_code')
                                            ->label(__('Material Code'))
                                            ->required()
                                            ->maxLength(50)
                                            ->placeholder('IS-...')
                                            ->unique(table: 'materials', column: 'material_code', ignoreRecord: true)
                                            ->helperText(__('Suggested prefix is IS-, or you can edit to any code.')),
                                        Forms\Components\TextInput::make('material_name')
                                            ->label(__('Material Name'))
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('unit')
                                            ->label(__('Unit'))
                                            ->required()
                                            ->maxLength(50),
                                        Forms\Components\Textarea::make('description')
                                            ->label(__('Description'))
                                            ->maxLength(65535)
                                            ->placeholder(__('Optional')),
                                    ])
                                    ->getSelectedRecordUsing(fn($state) => Material::find($state))
                                    ->fillEditOptionActionFormUsing(fn(Select $component) => $component->getSelectedRecord()?->attributesToArray())
                                    ->updateOptionUsing(function (array $data, Select $component) {
                                        $component->getSelectedRecord()?->update($data);
                                    })
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('unit')
                                    ->label(__('Unit'))
                                    ->disabled()
                                    ->dehydrated()
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('quantity')
                                    ->label(__('Quantity'))
                                    ->numeric()
                                    ->required()
                                    ->minValue(1)
                                    ->columnSpan(['md' => 1]),
                                // Forms\Components\TextInput::make('total_price')
                                //     ->label('Total amount')
                                //     ->numeric()
                                //     ->required()
                                //     ->minValue(0)
                                //     ->prefix('₫')
                                //     ->helperText('Enter total invoice amount (avg unit price = total / qty).')
                                //     ->columnSpan(['md' => 1]),
                                Forms\Components\Textarea::make('notes')
                                    ->label(__('Notes'))
                                    ->nullable()
                                    ->rows(2)
                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull(),

                        Forms\Components\Select::make('material_id')
                            ->label(__('Material'))
                            ->options(function (Forms\Get $get) {
                                $typeId = $get('peripheral_type_id');
                                if (!$typeId) {
                                    return [];
                                }
                                return Material::query()
                                    ->where('peripheral_type_id', $typeId)
                                    ->orderBy('material_code')
                                    ->get()
                                    ->mapWithKeys(fn($item) => [
                                        $item->id => $item->material_code . ' - ' . $item->material_name,
                                    ])
                                    ->all();
                            })
                            ->placeholder(fn(Forms\Get $get) => $get('peripheral_type_id') ? __('Select material') : __('Select peripheral type first'))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {

                                if (!$state) {
                                    $set('unit', null);
                                    return;
                                }

                                $material = Material::find($state);

                                if ($material) {
                                    $set('unit', $material->unit);
                                }
                            })
                            ->visible(fn(string $operation): bool => $operation !== 'create')
                            ->createOptionForm(fn(Forms\Get $get) => [
                                Forms\Components\Select::make('peripheral_type_id')
                                    ->label(__('Peripheral Type'))
                                    ->options(fn() => PeripheralType::orderBy('peripherals_type')->pluck('peripherals_type', 'id')->all())
                                    ->default($get('peripheral_type_id'))
                                    ->required()
                                    ->searchable(),
                                Forms\Components\TextInput::make('material_code')
                                    ->label(__('Material Code'))
                                    ->required()
                                    ->maxLength(50)
                                    ->default('IS-')
                                    ->placeholder('IS-...')
                                    ->unique(table: 'materials', column: 'material_code', ignoreRecord: true)
                                    ->helperText(__('Suggested prefix is IS-, or you can edit to any code.')),
                                Forms\Components\TextInput::make('material_name')
                                    ->label(__('Material Name'))
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('unit')
                                    ->label(__('Unit'))
                                    ->required()
                                    ->maxLength(50),
                                Forms\Components\Textarea::make('description')
                                    ->label(__('Description'))
                                    ->maxLength(65535)
                                    ->placeholder(__('Optional')),
                            ])
                            ->createOptionUsing(function (array $data): int {
                                $record = Material::create($data);
                                Notification::make()
                                    ->success()
                                    ->title(__('Material Created'))
                                    ->body(__("Successfully selected: :name", ['name' => $record->material_code . ' - ' . $record->material_name]))
                                    ->send();
                                return $record->id;
                            })
                            ->editOptionForm(fn(Forms\Get $get) => [
                                Forms\Components\Select::make('peripheral_type_id')
                                    ->label(__('Peripheral Type'))
                                    ->options(fn() => PeripheralType::orderBy('peripherals_type')->pluck('peripherals_type', 'id')->all())
                                    ->required()
                                    ->searchable(),
                                Forms\Components\TextInput::make('material_code')
                                    ->label(__('Material Code'))
                                    ->required()
                                    ->maxLength(50)
                                    ->placeholder('IS-...')
                                    ->unique(table: 'materials', column: 'material_code', ignoreRecord: true)
                                    ->helperText(__('Suggested prefix is IS-, or you can edit to any code.')),
                                Forms\Components\TextInput::make('material_name')
                                    ->label(__('Material Name'))
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('unit')
                                    ->label(__('Unit'))
                                    ->required()
                                    ->maxLength(50),
                                Forms\Components\Textarea::make('description')
                                    ->label(__('Description'))
                                    ->maxLength(65535)
                                    ->placeholder(__('Optional')),
                            ])
                            ->getSelectedRecordUsing(fn($state) => Material::find($state))
                            ->fillEditOptionActionFormUsing(fn(Select $component) => $component->getSelectedRecord()?->attributesToArray())
                            ->updateOptionUsing(function (array $data, Select $component) {
                                $component->getSelectedRecord()?->update($data);
                            })
                            ->columnSpan(2),


                        Forms\Components\TextInput::make('unit')
                            ->label(__('Unit'))
                            ->disabled()          // không cho sửa
                            ->dehydrated(false)   // không lưu xuống DB nếu không cần
                            ->visible(fn(string $operation): bool => $operation !== 'create')
                            ->columnSpan(1),


                        Forms\Components\TextInput::make('quantity')
                            ->label(__('Quantity'))
                            ->numeric()
                            ->required(fn(string $operation): bool => $operation !== 'create')
                            ->minValue(1)
                            ->visible(fn(string $operation): bool => $operation !== 'create')
                            ->columnSpan(['md' => 1]),

                        Forms\Components\TextInput::make('total_price')
                            ->label(__('Total amount'))
                            ->numeric()

                            ->minValue(0)
                            ->prefix('₫')
                            ->helperText(__('Enter total invoice amount (avg unit price = total / qty).'))
                            ->visible(fn(string $operation): bool => $operation !== 'create')
                            ->columnSpan(['md' => 1]),

                        Forms\Components\TextInput::make('warehouse_month')
                            ->label(__('Inbound month (MM/YYYY)'))
                            ->required()
                            ->placeholder(__('01/2025'))
                            ->maxLength(10)
                            ->default(fn() => now()->format('m/Y'))
                            ->columnSpan(['md' => 1]),

                        Forms\Components\DatePicker::make('warehouse_date')
                            ->label(__('Inbound date'))
                            ->required()
                            ->default(now())
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                $set('receipt_number', static::generateReceiptNumber($state));
                            })
                            ->columnSpan(['md' => 1]),

                        Forms\Components\Select::make('vendor_id')
                            ->label(__('Vendor'))
                            ->options(fn() => \App\Models\Vendor::all()->mapWithKeys(fn($v) => [$v->id => $v->name]))
                            ->searchable()
                            ->preload()
                            ->placeholder(__('Select vendor'))
                            ->columnSpan(1)
                            ->extraAttributes(['class' => 'text-sm']),

                        Forms\Components\Textarea::make('notes')
                            ->label(__('Notes'))
                            ->nullable()
                            ->rows(3)
                            ->visible(fn(string $operation): bool => $operation !== 'create')
                            ->columnSpan('2'),
                    ])
                    ->columns(['md' => 2]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return static::inventoryTable($table);
    }

    public static function inventoryTable(Table $table, ?string $period = null): Table
    {
        $asOfDate = InventoryPeriodNavigation::asOfDateString($period);
        $selectedPeriod = InventoryPeriodNavigation::selectedPeriod($period);
        $isMonthView = $selectedPeriod !== null
            && preg_match('/^(\d{2})\/(\d{4})$/', $selectedPeriod, $monthMatches);

        // For month view: extract month/year boundaries
        $monthStart = null;
        $prevMonthEnd = null;
        if ($isMonthView) {
            $mm = (int) $monthMatches[1];
            $yyyy = (int) $monthMatches[2];
            $monthStart = \Carbon\Carbon::createFromDate($yyyy, $mm, 1)->startOfDay()->toDateString();
            $prevMonthEnd = \Carbon\Carbon::createFromDate($yyyy, $mm, 1)->subDay()->endOfDay()->toDateString();
        }

        return $table
            ->modifyQueryUsing(function ($query) use ($asOfDate, $isMonthView, $monthStart, $prevMonthEnd) {

                if ($isMonthView) {
                    // ── Month view query ──────────────────────────────────────────
                    // All materials that appear in inbound OR outbound up to asOfDate
                    $allMaterials = WarehouseInbound::query()
                        ->selectRaw('MIN(id) as id, peripheral_type_id, material_id')
                        ->whereDate('warehouse_date', '<=', $asOfDate)
                        ->groupBy('peripheral_type_id', 'material_id');

                    // Tồn tháng trước = nhập ≤ prevMonthEnd − xuất ≤ prevMonthEnd
                    $inboundPrev = WarehouseInbound::query()
                        ->selectRaw('peripheral_type_id, material_id, SUM(quantity) as qty, MIN(id) as id')
                        ->whereDate('warehouse_date', '<=', $prevMonthEnd)
                        ->groupBy('peripheral_type_id', 'material_id');

                    $outboundPrev = WarehouseOutbound::active()
                        ->selectRaw('wo.peripheral_type_id, COALESCE(wo.material_id, wi.material_id) as material_id, SUM(wo.quantity) as qty')
                        ->from('warehouse_outbound as wo')
                        ->leftJoin('warehouse_inbound as wi', 'wo.inbound_id', '=', 'wi.id')
                        ->whereDate('wo.outbound_date', '<=', $prevMonthEnd)
                        ->groupBy('wo.peripheral_type_id', \DB::raw('COALESCE(wo.material_id, wi.material_id)'));

                    // Nhập tháng này
                    $inboundMonth = WarehouseInbound::query()
                        ->selectRaw('peripheral_type_id, material_id, SUM(quantity) as qty, COUNT(*) as lot_count, MIN(id) as id, SUM(total_price) as sum_total_price')
                        ->whereDate('warehouse_date', '>=', $monthStart)
                        ->whereDate('warehouse_date', '<=', $asOfDate)
                        ->groupBy('peripheral_type_id', 'material_id');

                    // Xuất tháng này
                    $outboundMonth = WarehouseOutbound::active()
                        ->selectRaw('wo.peripheral_type_id, COALESCE(wo.material_id, wi.material_id) as material_id, SUM(wo.quantity) as qty, SUM(wo.quantity * wo.unit_price) as out_value')
                        ->from('warehouse_outbound as wo')
                        ->leftJoin('warehouse_inbound as wi', 'wo.inbound_id', '=', 'wi.id')
                        ->whereDate('wo.outbound_date', '>=', $monthStart)
                        ->whereDate('wo.outbound_date', '<=', $asOfDate)
                        ->groupBy('wo.peripheral_type_id', \DB::raw('COALESCE(wo.material_id, wi.material_id)'));

                    return $query
                        ->with(['material', 'peripheralType'])
                        ->fromSub($allMaterials, 'warehouse_inbound')
                        ->leftJoinSub($inboundPrev, 'ip', function ($j) {
                            $j->on('warehouse_inbound.peripheral_type_id', '=', 'ip.peripheral_type_id')
                                ->on(\DB::raw('COALESCE(warehouse_inbound.material_id, 0)'), '=', \DB::raw('COALESCE(ip.material_id, 0)'));
                        })
                        ->leftJoinSub($outboundPrev, 'op', function ($j) {
                            $j->on('warehouse_inbound.peripheral_type_id', '=', 'op.peripheral_type_id')
                                ->on(\DB::raw('COALESCE(warehouse_inbound.material_id, 0)'), '=', \DB::raw('COALESCE(op.material_id, 0)'));
                        })
                        ->leftJoinSub($inboundMonth, 'im', function ($j) {
                            $j->on('warehouse_inbound.peripheral_type_id', '=', 'im.peripheral_type_id')
                                ->on(\DB::raw('COALESCE(warehouse_inbound.material_id, 0)'), '=', \DB::raw('COALESCE(im.material_id, 0)'));
                        })
                        ->leftJoinSub($outboundMonth, 'om', function ($j) {
                            $j->on('warehouse_inbound.peripheral_type_id', '=', 'om.peripheral_type_id')
                                ->on(\DB::raw('COALESCE(warehouse_inbound.material_id, 0)'), '=', \DB::raw('COALESCE(om.material_id, 0)'));
                        })
                        ->selectRaw('
                            warehouse_inbound.id as id,
                            warehouse_inbound.peripheral_type_id,
                            warehouse_inbound.material_id,
                            GREATEST(0, COALESCE(ip.qty, 0) - COALESCE(op.qty, 0))  as prev_stock,
                            COALESCE(im.qty, 0)                                       as month_inbound,
                            COALESCE(om.qty, 0)                                       as month_outbound,
                            GREATEST(0,
                                COALESCE(ip.qty, 0) - COALESCE(op.qty, 0)
                                + COALESCE(im.qty, 0) - COALESCE(om.qty, 0)
                            )                                                          as available_stock,
                            COALESCE(im.lot_count, 0)                                 as lot_count,
                            COALESCE(im.sum_total_price, 0)                           as sum_total_price,
                            NULL                                                       as first_warehouse_date,
                            NULL                                                       as last_warehouse_date,
                            0                                                          as total_quantity,
                            0                                                          as total_outbound,
                            0                                                          as avg_unit_price,
                            NULL                                                       as warehouse_months,
                            NULL                                                       as created_at
                        ');

                } else {
                    // ── All / Year view query (unchanged) ────────────────────────
                    $inboundSummary = WarehouseInbound::query()
                        ->selectRaw('
                            MIN(id) as id,
                            peripheral_type_id,
                            material_id,
                            SUM(quantity) as total_quantity,
                            SUM(total_price) as sum_total_price,
                            MIN(warehouse_date) as first_warehouse_date,
                            MAX(warehouse_date) as last_warehouse_date,
                            GROUP_CONCAT(DISTINCT warehouse_month ORDER BY warehouse_month SEPARATOR ", ") as warehouse_months,
                            COUNT(*) as lot_count
                        ')
                        ->whereDate('warehouse_date', '<=', $asOfDate)
                        ->groupBy('peripheral_type_id', 'material_id');

                    $outboundSummary = WarehouseOutbound::active()
                        ->selectRaw('
                            wo.peripheral_type_id,
                            COALESCE(wo.material_id, wi.material_id) as material_id,
                            SUM(wo.quantity) as out_qty,
                            SUM(wo.quantity * wo.unit_price) as out_value
                        ')
                        ->from('warehouse_outbound as wo')
                        ->leftJoin('warehouse_inbound as wi', 'wo.inbound_id', '=', 'wi.id')
                        ->whereDate('wo.outbound_date', '<=', $asOfDate)
                        ->groupBy('wo.peripheral_type_id', \DB::raw('COALESCE(wo.material_id, wi.material_id)'));

                    return $query
                        ->with(['material', 'peripheralType'])
                        ->fromSub($inboundSummary, 'warehouse_inbound')
                        ->leftJoinSub($outboundSummary, 'outbounds', function ($join) {
                            $join->on('warehouse_inbound.peripheral_type_id', '=', 'outbounds.peripheral_type_id')
                                ->on(\DB::raw('COALESCE(warehouse_inbound.material_id, 0)'), '=', \DB::raw('COALESCE(outbounds.material_id, 0)'));
                        })
                        ->selectRaw('
                            warehouse_inbound.id,
                            warehouse_inbound.peripheral_type_id,
                            warehouse_inbound.material_id,
                            warehouse_inbound.total_quantity,
                            warehouse_inbound.sum_total_price,
                            warehouse_inbound.first_warehouse_date,
                            warehouse_inbound.last_warehouse_date,
                            warehouse_inbound.warehouse_months,
                            warehouse_inbound.lot_count,
                            COALESCE(outbounds.out_qty, 0) as total_outbound,
                            COALESCE(outbounds.out_value, 0) as total_outbound_value,
                            GREATEST(0, warehouse_inbound.total_quantity - COALESCE(outbounds.out_qty, 0)) as available_stock,
                            CASE
                                WHEN (warehouse_inbound.total_quantity - COALESCE(outbounds.out_qty, 0)) > 0
                                THEN (warehouse_inbound.sum_total_price - COALESCE(outbounds.out_value, 0)) / (warehouse_inbound.total_quantity - COALESCE(outbounds.out_qty, 0))
                                ELSE 0
                            END as avg_unit_price
                        ');
                }
            })
            ->columns(array_filter([
                TextColumn::make('material.material_name')
                    ->label(__('Material'))
                    ->sortable()
                    ->searchable()
                    ->formatStateUsing(fn($state, $record) => new \Illuminate\Support\HtmlString("
                        <div class='leading-tight'>
                            <span class='text-sm font-medium'>{$state}</span><br>
                            <span class='text-xs text-gray-500'>{$record->material?->material_code}</span>
                        </div>
                    "))
                    ->default('-'),

                TextColumn::make('peripheralType.peripherals_type')
                    ->label(__('Peripheral Types'))
                    ->sortable()
                    ->searchable(),

                // ── Month view columns ─────────────────────────────────────────
                $isMonthView ? TextColumn::make('prev_stock')
                    ->label(__('Prev Stock'))
                    ->getStateUsing(fn($record) => $record->prev_stock ?? 0)
                    ->numeric()
                    ->sortable(query: fn($query, string $direction) => $query->orderBy('prev_stock', $direction))
                    ->summarize(Sum::make()->label(__('Total')))
                : null,

                $isMonthView ? TextColumn::make('month_inbound')
                    ->label(__('Inbound'))
                    ->getStateUsing(fn($record) => $record->month_inbound ?? 0)
                    ->numeric()
                    ->color('success')
                    ->sortable(query: fn($query, string $direction) => $query->orderBy('month_inbound', $direction))
                    ->summarize(Sum::make()->label(__('Total')))
                : null,

                $isMonthView ? TextColumn::make('month_outbound')
                    ->label(__('Outbound'))
                    ->getStateUsing(fn($record) => $record->month_outbound ?? 0)
                    ->numeric()
                    ->color('danger')
                    ->sortable(query: fn($query, string $direction) => $query->orderBy('month_outbound', $direction))
                    ->summarize(Sum::make()->label(__('Total')))
                : null,

                TextColumn::make('available_stock')
                    ->label($isMonthView ? __('Closing Stock') : __('Current Stock'))
                    ->getStateUsing(fn($record) => $record->available_stock ?? 0)
                    ->numeric()
                    ->badge()
                    ->weight('bold')
                    ->color('danger')
                    ->sortable(query: fn($query, string $direction) => $query->orderBy('available_stock', $direction))
                    ->summarize(Sum::make()->label(__('Total'))),

                // ── All / Year view columns ────────────────────────────────────
                !$isMonthView ? TextColumn::make('total_quantity')
                    ->label(__('Total Received'))
                    ->getStateUsing(fn($record) => $record->total_quantity ?? 0)
                    ->sortable(query: fn($query, $dir) => $query->orderBy('total_quantity', $dir))
                : null,

                !$isMonthView ? TextColumn::make('total_outbound')
                    ->label(__('Total Outbound'))
                    ->getStateUsing(fn($record) => $record->total_outbound ?? 0)
                : null,

                !$isMonthView ? TextColumn::make('lot_count')
                    ->label(__('Lot Number'))
                    ->badge()
                    ->color('info')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->formatStateUsing(fn($state) => "{$state} " . __('lot(s)'))
                    ->sortable(query: fn($query, string $direction) => $query->orderBy('lot_count', $direction))
                : null,

                !$isMonthView ? TextColumn::make('total_value')
                    ->label(__('Total Stock Value'))
                    ->getStateUsing(fn($record) => ($record->available_stock ?? 0) * ($record->avg_unit_price ?? 0))
                    ->money('VND')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(query: fn($query, string $direction) => $query->orderBy('available_stock', $direction))
                : null,

                !$isMonthView ? TextColumn::make('avg_unit_price')
                    ->label(__('Avg Unit Price'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->getStateUsing(fn($record) => $record->avg_unit_price ?? 0)
                    ->money('VND')
                    ->sortable(query: fn($query, string $direction) => $query->orderBy('avg_unit_price', $direction))
                : null,

                !$isMonthView ? TextColumn::make('total_value_with_vat')
                    ->label(__('Total Amount (8% VAT)'))
                    ->getStateUsing(fn($record) => (($record->available_stock ?? 0) * ($record->avg_unit_price ?? 0)) * 1.08)
                    ->money('VND')
                    ->toggleable(isToggledHiddenByDefault: true)
                : null,

                !$isMonthView ? TextColumn::make('warehouse_months')
                    ->label(__('By Month'))
                    ->badge()
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->limit(50)
                : null,

                !$isMonthView ? TextColumn::make('first_warehouse_date')
                    ->label(__('First Receipt Date'))
                    ->date(__('date_format'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(query: fn($query, string $direction) => $query->orderBy('first_warehouse_date', $direction))
                : null,

                !$isMonthView ? TextColumn::make('last_warehouse_date')
                    ->label(__('Last Receipt Date'))
                    ->date(__('date_format'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(query: fn($query, string $direction) => $query->orderBy('last_warehouse_date', $direction))
                : null,

                TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime(__('datetime_format'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ]))
            ->filters([
                SelectFilter::make('peripheral_type_id')
                    ->label(__('Peripheral type'))
                    ->options(fn() => PeripheralType::orderBy('peripherals_type')->pluck('peripherals_type', 'id')->all())
                    ->searchable(),

                SelectFilter::make('warehouse_month')
                    ->label(__('Month'))
                    ->options(
                        WarehouseInbound::distinct()
                            ->pluck('warehouse_month')
                            ->mapWithKeys(fn($month) => [$month => $month])
                    ),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('assign_to_user')
                        ->label(__('Assign to user'))
                        ->icon('heroicon-o-user-plus')
                        ->color('success')
                        ->modalWidth('3xl')
                        ->mountUsing(function (Forms\Form $form, $record) {
                            $pt = isset($record->peripheral_type_id) ? PeripheralType::find($record->peripheral_type_id) : null;
                            $available = (isset($record->peripheral_type_id) && isset($record->material_id))
                                ? WarehouseInbound::getAvailableStockByMaterial($record->peripheral_type_id, $record->material_id)
                                : 0;
                            $material = isset($record->material_id) ? Material::find($record->material_id) : null;
                            $inbound = (isset($record->peripheral_type_id))
                                ? app(\App\Services\StockAssetSyncService::class)->resolveLatestInbound($record->peripheral_type_id, $record->material_id ?? null)
                                : null;

                            $isTrackable = $pt && $pt->isTrackableAsset();
                            $hwTypeId = $pt?->default_hardware_type_id
                                ?: ($isTrackable ? (\App\Models\HardwareType::getTypeIdsByCategory($pt->asset_category)[0] ?? null) : null);

                            $units = [];
                            if ($isTrackable) {
                                $units[] = ['IS_Code' => '', 'Asset_Code' => null];
                            }

                            $form->fill([
                                'quantity' => $available > 0 ? 1 : 0,
                                'outbound_date' => now()->toDateString(),
                                'register_as_asset' => $isTrackable,
                                'asset_category' => $pt?->asset_category,
                                'asset_hardware_type' => $hwTypeId,
                                'asset_specifications' => $material?->material_name ?? $pt?->peripherals_type ?? '',
                                'vendor_id' => $inbound?->vendor_id,
                                'assign_target' => 'user',
                                'asset_units' => $units ?: [['IS_Code' => '', 'Asset_Code' => null]],
                            ]);
                        })
                        ->form([
                            Forms\Components\Select::make('user_id')
                                ->label(__('Select User'))
                                ->placeholder(__('Search by ID, name, or department'))
                                ->searchable()
                                ->live()
                                ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                                    if ($state) {
                                        $user = \App\Models\User::find($state);
                                        if ($user) {
                                            $set('assigned_department', $user->department);
                                            if ($user->factory_id) {
                                                $set('asset_factory_id', $user->factory_id);
                                            }
                                        }
                                    }
                                })
                                ->getSearchResultsUsing(function (string $search) {
                                    return \App\Models\User::searchByTerm($search)
                                        ->get()
                                        ->mapWithKeys(function ($user) {
                                            return [$user->id => \App\Models\User::toSelectOption($user)];
                                        })
                                        ->toArray();
                                })
                                ->getOptionLabelUsing(function ($value) {
                                    $user = \App\Models\User::find($value);
                                    if ($user) {
                                        $label = "{$user->manv} - {$user->name}";
                                        if ($user->department) {
                                            $label .= " ({$user->department})";
                                        }
                                        return $label;
                                    }
                                    return null;
                                })
                                ->required(),

                            Forms\Components\TextInput::make('quantity')
                                ->label(__('Quantity to Assign'))
                                ->numeric()
                                ->required()
                                ->minValue(1)
                                ->live(debounce: 350)
                                ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                                    if ($get('register_as_asset')) {
                                        \App\Filament\Support\StockAssetFormHelper::syncUnitsState(max(1, (int) $state), $get, $set);
                                    }
                                })
                                ->maxValue(function ($record) {
                                    if (isset($record->peripheral_type_id) && isset($record->material_id)) {
                                        return \App\Models\WarehouseInbound::getAvailableStockByMaterial(
                                            $record->peripheral_type_id,
                                            $record->material_id
                                        );
                                    }
                                    return 0;
                                })
                                ->helperText(function ($record) {
                                    if (isset($record->peripheral_type_id) && isset($record->material_id)) {
                                        $available = \App\Models\WarehouseInbound::getAvailableStockByMaterial(
                                            $record->peripheral_type_id,
                                            $record->material_id
                                        );
                                        return __("Current stock: :available units (weighted average unit price)", ['available' => $available]);
                                    }
                                    return __("Current stock: 0 units");
                                }),

                            Forms\Components\DatePicker::make('outbound_date')
                                ->label(__('Outbound Date'))
                                ->required()
                                ->default(now()->toDateString()),

                            Forms\Components\Textarea::make('notes')
                                ->label(__('Notes'))
                                ->rows(2)
                                ->nullable(),

                            ...\App\Filament\Support\StockAssetFormHelper::buildRegistrationSchema(isModalContext: false),
                        ])
                        ->action(function (array $data, $record) {
                            $warehouseService = new \App\Services\WarehouseService();
                            try {
                                $createdAssets = \Illuminate\Support\Facades\DB::transaction(function () use ($warehouseService, $data, $record) {
                                    $outboundDate = $data['outbound_date'] ?? now()->toDateString();
                                    $outboundCode = WarehouseOutboundResource::generateOutboundCode($outboundDate);
                                    $outboundMonth = \Carbon\Carbon::parse($outboundDate)->format('m/Y');

                                    $distributedRecords = $warehouseService->assignToUserWithAverage(
                                        peripheral_type_id: $record->peripheral_type_id,
                                        material_id: $record->material_id ?? null,
                                        warehouse_outbound: $outboundCode,
                                        quantity: $data['quantity'],
                                        user_id: $data['user_id'],
                                        outbound_month: $outboundMonth,
                                        notes: $data['notes'] ?? null,
                                        outbound_date: $outboundDate,
                                    );

                                    if (!empty($data['register_as_asset']) && !empty($data['asset_units'])) {
                                        return app(\App\Services\StockAssetSyncService::class)
                                            ->createAssetsFromOutbounds($distributedRecords, $data);
                                    }

                                    return collect();
                                });

                                $body = __("Successfully assigned :quantity items to the user", ['quantity' => $data['quantity']]);
                                if ($createdAssets->isNotEmpty()) {
                                    $body .= ' • ' . __('Also registered :count tracked asset(s).', ['count' => $createdAssets->count()]);
                                }

                                $notif = \Filament\Notifications\Notification::make()
                                    ->success()
                                    ->title(__('Assignment Successful'))
                                    ->body($body);

                                if ($createdAssets->isNotEmpty()) {
                                    $targetUrl = \App\Filament\Support\StockAssetFormHelper::targetResourceUrl($data['asset_category'] ?? null);
                                    if ($targetUrl) {
                                        $notif->actions([
                                            \Filament\Notifications\Actions\Action::make('view_assets')
                                                ->label(__('View Assets'))
                                                ->url($targetUrl),
                                        ]);
                                    }
                                }

                                $notif->send();
                            } catch (\Illuminate\Validation\ValidationException $e) {
                                throw $e;
                            } catch (\Exception $e) {
                                \Filament\Notifications\Notification::make()
                                    ->danger()
                                    ->title(__('Error'))
                                    ->body($e->getMessage())
                                    ->send();

                                throw $e;
                            }
                        })
                        ->visible(function ($record) use ($isMonthView, $selectedPeriod) {
                            if ($isMonthView && $selectedPeriod !== now()->format('m/Y')) {
                                return false;
                            }

                            if (isset($record->peripheral_type_id) && isset($record->material_id)) {
                                return \App\Models\WarehouseInbound::getAvailableStockByMaterial(
                                    $record->peripheral_type_id,
                                    $record->material_id
                                ) > 0;
                            }
                            return false;
                        })
                        ->modalHeading(__('Assign Equipment'))
                        ->modalDescription(__('Items are issued using the weighted average unit price.')),

                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ])
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('export_stock')
                    ->label(__('Export Stock Report'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->form([
                        Forms\Components\Select::make('month')
                            ->label(__('Report month'))
                            ->options(function () {
                                $inboundMonths = WarehouseInbound::query()
                                    ->select('warehouse_month')
                                    ->distinct()
                                    ->pluck('warehouse_month');
                                $outboundMonths = \App\Models\WarehouseOutbound::query()
                                    ->select('outbound_month')
                                    ->distinct()
                                    ->pluck('outbound_month');
                                $all = $inboundMonths->merge($outboundMonths)->unique()->sortByDesc(function ($m) {
                                    $parts = explode('/', $m);
                                    return (int) ($parts[1] ?? 0) * 100 + (int) ($parts[0] ?? 0);
                                })->values()->mapWithKeys(fn($m) => [$m => $m]);
                                return $all->all();
                            })
                            ->default(now()->format('m/Y'))
                            ->required()
                            ->helperText(__('You can export stock report for any month (e.g. January) even if current month is different.')),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $month = $data['month'] ?? now()->format('m/Y');
                        return (new MaterialStockTemplateExport($month))
                            ->download('bang_ke_ton_kho_' . str_replace('/', '_', $month) . '.xlsx');
                    }),
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('last_warehouse_date', 'desc')
            ->deferLoading();
    }

    public static function monthlyTable(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('warehouse_month')->label(__('Month'))->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('warehouse_date')->label(__('Date'))->date(__('date_format'))->sortable(),
                TextColumn::make('invoice_code')->label(__('Invoice Code'))->searchable()->default('-')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('receipt_number')->label(__('Receipt Number'))->searchable()->default('-')->color('danger'),
                TextColumn::make('peripheralType.peripherals_type')->label(__('Peripheral Type'))->searchable(),
                TextColumn::make('material.material_name')->label(__('Material'))
                    ->searchable()
                    ->formatStateUsing(fn($state, $record) => new \Illuminate\Support\HtmlString("
                        <div class='leading-tight'>
                            <span class='text-sm font-medium'>{$state}</span><br>
                            <span class='text-xs text-gray-500'>{$record->material?->material_code}</span>
                        </div>
                    "))
                    ->default('-'),
                TextColumn::make('quantity')->label(__('Quantity'))->sortable()->numeric()->color('danger')->badge(),
                TextColumn::make('material.unit')->label(__('Unit'))->default('-')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('total_price')
                    ->label(__('Total amount'))
                    ->toggleable(isToggledHiddenByDefault: true)

                    ->numeric(decimalPlaces: 0)
                    ->money('VND')
                    ->sortable(),
                TextColumn::make('average_unit_price')
                    ->label(__('Avg Unit Price'))
                    ->getStateUsing(fn($record) => $record->quantity ? $record->total_price / $record->quantity : 0)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->money('VND'),
                TextColumn::make('total_price_with_vat')
                    ->label(__('Total Amount (8% VAT)'))
                    ->getStateUsing(fn($record) => $record->total_price * 1.08)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->money('VND'),
                TextColumn::make('vendor.name')->label(__('Vendor'))->searchable()->default('-'),
                TextColumn::make('material.notes')->label(__('Notes'))->limit(30)->default('-')->toggleable(isToggledHiddenByDefault: true),

            ])
            ->defaultSort('warehouse_date', 'desc')
            ->filters([
                \Filament\Tables\Filters\Filter::make('warehouse_date_range')
                    ->label(__('Date range'))
                    ->form([
                        Forms\Components\DatePicker::make('from')->label(__('From')),
                        Forms\Components\DatePicker::make('until')->label(__('To')),
                    ])
                    ->query(function (\Illuminate\Database\Eloquent\Builder $query, array $data): \Illuminate\Database\Eloquent\Builder {
                        return $query
                            ->when($data['from'] ?? null, fn($q, $date) => $q->whereDate('warehouse_date', '>=', $date))
                            ->when($data['until'] ?? null, fn($q, $date) => $q->whereDate('warehouse_date', '<=', $date));
                    }),
            ], \Filament\Tables\Enums\FiltersLayout::Dropdown)
            ->filtersFormColumns(1)
            ->bulkActions([
                Tables\Actions\BulkAction::make('export_excel')
                    ->label(__('Export Excel'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function (Collection $records) {
                        // Kiểm tra 1 lần duy nhất
                        $invalid = $records->pluck('vendor_id')->unique()->count() > 1
                            || $records->pluck('receipt_number')->unique()->count() > 1
                            || $records->pluck('invoice_code')->unique()->count() > 1;

                        if ($invalid) {
                            Notification::make()
                                ->title(__('Cannot export!'))
                                ->body(__('Please select only records with the same supplier, receipt number, and invoice code.'))
                                ->danger()
                                ->send();
                            return;
                        }

                        return (new MaterialImportTemplateExport($records))
                            ->download('phieu_nhap_' . now()->format('d_m_Y') . '.xlsx');
                    })
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWarehouseInbounds::route('/'),
            'monthly' => Pages\ListWarehouseInboundByMonth::route('/monthly'),
            'create' => Pages\CreateWarehouseInbound::route('/create'),
            'view' => Pages\ViewWarehouseInbound::route('/{record}'),
            'edit' => Pages\EditWarehouseInbound::route('/{record}/edit'),
        ];
    }
}