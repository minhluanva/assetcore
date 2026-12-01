<?php

namespace App\Filament\Resources\AssetResource\Forms;

use App\Filament\Resources\CostCodeResource;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use App\Models\AssetStatus;
use App\Models\Brand;
use App\Models\CostCode;
use App\Models\Division;
use App\Models\HardwareType;
use App\Models\ProductModel;
use Filament\Forms\Form;
use Filament\Notifications\Notification;

class CommonFormComponents
{
    public static function getBasicDetailsSection($assetType, $brandPlaceholder, $modelPlaceholder, bool $showAssetType = true): Section
    {
        // For software, use a simpler brand-only workflow
        if ($assetType === 'software') {
            return static::getSoftwareBrandSection($brandPlaceholder);
        }

        // For hardware and peripherals, use a simplified workflow without brand/model
        return Section::make(__('Asset Details'))
            ->icon('heroicon-o-clipboard-document-list')
            ->schema([
                ...($showAssetType ? [] : [
                    Hidden::make('asset_type')->default($assetType),
                ]),
                Grid::make(2)
                    ->schema(array_values(array_filter([
                        $showAssetType ? TextInput::make('asset_type')
                            ->label(__('Loại Tài sản'))
                            ->required()
                            ->default($assetType)
                            ->disabled()
                            ->inlineLabel() : null,
                        TextInput::make('Asset_Code')
                            ->label(__('Asset Code'))
                            ->nullable()
                            ->placeholder(__('#A21BQWXGA'))
                            ->unique(ignoreRecord: true, table: 'assets', column: 'Asset_Code')
                            ->validationMessages([
                                'unique' => __('This Asset Code already exists. Please choose another.'),
                            ])
                            ->inlineLabel(),
                        Select::make('factory_id')
                            ->label(__('Factory / Location'))
                            ->options(fn () => \App\Models\DeviceLocation::getSelectOptions())
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->placeholder(__('Select Factory / Location'))
                            ->inlineLabel(),
                        Select::make('asset_status')
                            ->label(__('Asset Status'))
                            ->options(fn() => AssetStatus::pluck('asset_status', 'id'))
                            ->default(fn () => AssetStatus::findByEnglishName('Pending')?->id ?? 2)
                            ->helperText(__('Active / Pending / Inactive are calculated automatically from Asset Code and assignment.'))
                            ->required()
                            ->columnSpan($showAssetType ? 1 : 2)
                            ->inlineLabel(),
                    ]))),
            ]);
    }

    public static function getPurchaseSection(): Section
    {
        return Section::make(__('Purchase Details'))
            ->icon('heroicon-o-banknotes')
            ->schema([
                Grid::make(1)
                    ->schema([
                        // TextInput::make('purchase_order_no')
                        //     ->label('Purchase Order No.')
                        //     ->required()
                        //     ->placeholder('20230001')
                        //     ->inlineLabel(),
                        // TextInput::make('sales_invoice_no')
                        //     ->label('Sales Invoice No.')
                        //     ->required()
                        //     ->placeholder('74920001')
                        //     ->inlineLabel(),
                        TextInput::make('purchase_order_amount')
                            ->label(__('Purchase Cost'))
                            ->nullable()
                            ->numeric()
                            ->placeholder(__('50000'))
                            ->inlineLabel(),
                        TextInput::make('requestor')
                            ->label(__('Requestor'))
                            ->nullable()
                            ->placeholder(__('John Smith'))
                            ->inlineLabel(),
                    ]),
            ]);
    }

    public static function getLifecycleSection(): Section
    {
        return Section::make(__('Lifecycle Information'))
            ->icon('heroicon-o-calendar')
            ->description(__('Track acquisition and end-of-life dates for this asset.'))
            ->collapsible()
            ->schema([
                DatePicker::make('acquisition_date')
                    ->label(__('Acquisition Date'))
                    ->required()
                    ->default(now())
                    ->native(false)
                    ->displayFormat(__('date_format'))
                    ->prefixIcon('heroicon-o-calendar-days')
                    ->columnSpanFull(),

                TextInput::make('lifecycle_duration')
                    ->label(__('Lifecycle Duration'))
                    ->numeric()
                    ->default(null)
                    ->minValue(1)
                    ->maxValue(99)
                    ->suffix(__('Years'))
                    ->prefixIcon('heroicon-o-clock')
                    ->placeholder('e.g. 5')
                    ->columnSpanFull(),

                DatePicker::make('retirement_date')
                    ->label(__('Retirement Date'))
                    ->nullable()
                    ->native(false)
                    ->displayFormat(__('date_format'))
                    ->minDate(fn($get) => $get('acquisition_date'))
                    ->default(now()->addYears(8))
                    ->prefixIcon('heroicon-o-archive-box')
                    ->helperText(__('*Auto-calculated from duration*'))
                    ->hintIcon('heroicon-m-information-circle')
                    ->columnSpanFull(),
            ]);
    }

    public static function getVendorSection(bool $required = true, bool $collapsible = false): Section
    {
        return Section::make(__('Vendor Information'))
            ->icon('heroicon-o-building-office')
            ->collapsible($collapsible)
            ->collapsed(fn ($record = null) => $collapsible && empty($record?->purchases?->first()?->vendor_id))
            ->schema([
                Select::make('vendor_id')
                    ->label(__('Vendor'))
                    ->options(fn() => \App\Models\Vendor::pluck('name', 'id'))
                    ->required($required)
                    ->nullable(!$required)
                    ->createOptionForm([
                        Section::make(__('Basic Information'))
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('name')
                                            ->label(__('Vendor Name'))
                                            ->required()
                                            ->placeholder(__('ABC Computer Solutions'))
                                            ->inlineLabel(),
                                        TextInput::make('contact_person')
                                            ->placeholder(__('John Smith'))
                                            ->inlineLabel(),
                                        TextInput::make('email')
                                            ->email()
                                            ->placeholder(__('contact@abc.com'))
                                            ->inlineLabel(),
                                        TextInput::make('url')
                                            ->label(__('URL'))
                                            ->placeholder(__('www.abccomputers.com'))
                                            ->inlineLabel(),
                                    ]),

                            ]),

                        Section::make(__('Contact Numbers'))
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('tel_no_1')
                                            ->label(__('Telephone No. 1'))
                                            ->tel()
                                            ->placeholder(__('(02) 8123-4567'))
                                            ->inlineLabel(),
                                        TextInput::make('tel_no_2')
                                            ->label(__('Telephone No. 2'))
                                            ->tel()
                                            ->placeholder(__('(02) 8765-4321'))
                                            ->inlineLabel(),
                                        TextInput::make('mobile_number')
                                            ->numeric()
                                            ->placeholder(__('09123456789'))
                                            ->inlineLabel(),
                                    ]),
                            ]),

                        // Second Column
                        Section::make(__('Address Information'))
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('address_1')
                                            ->label(__('Address 1'))
                                            ->required()
                                            ->placeholder(__('123 Main Street'))
                                            ->inlineLabel(),
                                        TextInput::make('address_2')
                                            ->label(__('Address 2'))
                                            ->placeholder(__('Floor 2, Suite 205'))
                                            ->inlineLabel(),
                                        TextInput::make('city')
                                            ->placeholder(__('Makati City'))
                                            ->inlineLabel(),
                                    ]),

                            ]),
                        Section::make(__('Additional Information'))
                            ->schema([
                                Textarea::make('remarks')
                                    ->label(__('Remarks'))
                                    ->placeholder(__('Preferred vendor for IT equipment'))
                                    ->inlineLabel(),
                            ]),
                    ])
                    ->createOptionUsing(function ($data) {
                        $vendor = \App\Models\Vendor::create([
                            'name' => $data['name'],
                            'address_1' => $data['address_1'],
                            'address_2' => $data['address_2'],
                            'city' => $data['city'],
                            'tel_no_1' => $data['tel_no_1'],
                            'tel_no_2' => $data['tel_no_2'],
                            'contact_person' => $data['contact_person'],
                            'mobile_number' => $data['mobile_number'],
                            'email' => $data['email'],
                            'url' => $data['url'],
                            'remarks' => $data['remarks'],
                        ]);

                        Notification::make()
                            ->title(__('Vendor created successfully'))
                            ->success()
                            ->send();

                        return $vendor->id;
                    })
                    ->searchable()
                    ->preload()
                    ->inlineLabel(),
            ]);
    }

    public static function shouldHideSingleCategoryType(?string $category): bool
    {
        if ($category !== HardwareType::CATEGORY_MONITOR) {
            return false;
        }

        return count(HardwareType::getTypeIdsByCategory(HardwareType::CATEGORY_MONITOR)) === 1;
    }

    public static function getHardwareTypeField(?string $category = null): \Filament\Forms\Components\Component
    {
        if (static::shouldHideSingleCategoryType($category)) {
            $ids = HardwareType::getTypeIdsByCategory(HardwareType::CATEGORY_MONITOR);
            return Hidden::make('hardware_type')
                ->default($ids[0] ?? null)
                ->required();
        }

        return static::getHardwareTypeSelect($category);
    }

    public static function getHardwareTypeSelect(?string $category = null): Select
    {
        return Select::make('hardware_type')
            ->label($category === HardwareType::CATEGORY_TOOL ? __('Tool Type (CCDC)') : __('Hardware Type'))
            ->options(fn () => $category
                ? HardwareType::getOptionsByCategory($category)
                : HardwareType::orderBy('hardware_type')->pluck('hardware_type', 'id'))
            ->default(function () use ($category) {
                if ($category === HardwareType::CATEGORY_MONITOR) {
                    $ids = HardwareType::getTypeIdsByCategory(HardwareType::CATEGORY_MONITOR);
                    return $ids[0] ?? null;
                }
                return null;
            })
            ->required()
            ->createOptionForm([
                TextInput::make('hardware_type')
                    ->label($category === HardwareType::CATEGORY_TOOL ? __('Tool Type Name') : __('Hardware Type'))
                    ->required()
                    ->placeholder($category === HardwareType::CATEGORY_TOOL ? __('Barcode Scanner, UPS, Label Printer...') : __('Desktop, Laptop, Server')),
                Select::make('category')
                    ->label(__('Category'))
                    ->options(HardwareType::categoryOptions())
                    ->default($category ?? HardwareType::CATEGORY_COMPUTER)
                    ->disabled(fn () => $category !== null)
                    ->dehydrated()
                    ->required(),
                TextInput::make('default_lifecycle')
                    ->label(__('Default Lifecycle (Years)'))
                    ->numeric()
                    ->default($category === HardwareType::CATEGORY_COMPUTER ? 6 : 3),
            ])
            ->createOptionUsing(function ($data) use ($category) {
                $resolvedCategory = $category ?? ($data['category'] ?? HardwareType::CATEGORY_COMPUTER);
                $hardwareType = HardwareType::create([
                    'hardware_type' => $data['hardware_type'],
                    'category' => $resolvedCategory,
                    'default_lifecycle' => $data['default_lifecycle'] ?? 5,
                ]);

                Notification::make()
                    ->title(__('Record Created'))
                    ->body(__('Hardware Type :type has been created.', ['type' => $hardwareType->hardware_type]))
                    ->success()
                    ->send();

                return $hardwareType->id;
            })
            ->searchable()
            ->reactive()
            ->afterStateUpdated(function ($state, callable $set) {
                if ($state) {
                    $type = HardwareType::find($state);
                    $set('lifecycle_duration', $type?->default_lifecycle ?? null);
                }
            })
            ->preload()
            ->inlineLabel();
    }

    public static function getEmployeeAssignmentSection(bool $allowDepartmentOrLocation = false, bool $alwaysExpanded = false): Section
    {
        return Section::make($allowDepartmentOrLocation ? __('Employee / Department Assignment') : __('Employee Assignment'))
            ->icon('heroicon-o-user')
            ->description($allowDepartmentOrLocation
                ? __('Assign to an employee, or directly to a department / area for shared equipment.')
                : __('Optionally assign this asset to an employee immediately'))
            ->schema([
                Grid::make(2)
                    ->schema([
                        Select::make('manv')
                            ->label(__('User'))
                            ->placeholder(__('Search by Mã NV, name or department'))
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search) {
                                return \App\Models\User::searchByTerm($search)
                                    ->get()
                                    ->mapWithKeys(function ($user) {
                                        return [$user->manv => \App\Models\User::toSelectOption($user)];
                                    })
                                    ->toArray();
                            })
                            ->getOptionLabelUsing(function ($value) {
                                $user = \App\Models\User::where('manv', $value)->first();
                                return $user ? \App\Models\User::toSelectOption($user) : null;
                            })
                            ->nullable()
                            ->reactive()
                            ->inlineLabel(),
                        TextInput::make('assigned_department')
                            ->label(__('Assigned Department'))
                            ->placeholder(__('e.g., Carseat, Airbag, Office, MIC...'))
                            ->datalist(fn () => static::getDepartmentDatalistOptions())
                            ->visible(function ($get, $record = null) use ($allowDepartmentOrLocation) {
                                if ($allowDepartmentOrLocation) {
                                    return true;
                                }
                                $typeId = $get('hardware_type') ?? $record?->hardware?->hardware_type;
                                return $typeId ? !in_array((int) $typeId, \App\Models\Hardware::getComputerHardwareTypeGroups()['computers'], true) : false;
                            })
                            ->inlineLabel(),
                        TextInput::make('assigned_location')
                            ->label(__('Area / Position / Line'))
                            ->placeholder(__('e.g., Line 1, QC Desk, Meeting Room...'))
                            ->visible(function ($get, $record = null) use ($allowDepartmentOrLocation) {
                                if ($allowDepartmentOrLocation) {
                                    return true;
                                }
                                $typeId = $get('hardware_type') ?? $record?->hardware?->hardware_type;
                                return $typeId ? !in_array((int) $typeId, \App\Models\Hardware::getComputerHardwareTypeGroups()['computers'], true) : false;
                            })
                            ->inlineLabel(),
                    ]),
            ])
            ->collapsible()
            ->collapsed(fn ($record = null) => !$alwaysExpanded && empty($record?->currentAssignment?->employee_id) && empty($record?->currentAssignment?->assigned_department) && empty($record?->currentAssignment?->assigned_location));
    }

    public static function getDepartmentDatalistOptions(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('department_datalist_options', 300, function (): array {
            $userDepts = \App\Models\User::query()
                ->whereNotNull('department')
                ->where('department', '!=', '')
                ->distinct()
                ->pluck('department')
                ->all();

            $assignDepts = \App\Models\Assignment::query()
                ->whereNotNull('assigned_department')
                ->where('assigned_department', '!=', '')
                ->distinct()
                ->pluck('assigned_department')
                ->all();

            $merged = array_values(array_unique(array_filter(array_merge($userDepts, $assignDepts))));
            sort($merged);
            return $merged;
        });
    }

    public static function getSoftwareBrandSection($brandPlaceholder): Section
    {
        return Section::make(__('Asset Details'))
            ->icon('heroicon-o-clipboard-document-list')
            ->schema([
                Grid::make(3)
                    ->schema([
                        TextInput::make('asset_type')
                            ->label(__('Loại Tài sản'))
                            ->required()
                            ->default('software')
                            ->disabled()
                            ->inlineLabel(),
                        Select::make('asset_status')
                            ->label(__('Asset Status'))
                            ->options(fn() => AssetStatus::pluck('asset_status', 'id'))
                            ->default(fn () => AssetStatus::findByEnglishName('Pending')?->id ?? 2)
                            ->helperText(__('Active / Pending / Inactive are calculated automatically from Asset Code and assignment.'))
                            ->required()
                            ->inlineLabel(),
                        TextInput::make('Asset_Code')
                            ->label(__('Asset Code'))
                            ->nullable()
                            ->placeholder(__('#A21BQWXGA'))
                            ->unique(ignoreRecord: true, table: 'assets', column: 'Asset_Code')
                            ->validationMessages([
                                'unique' => __('This Asset Code already exists. Please choose another.'),
                            ])
                            ->inlineLabel(),
                    ]),
                Grid::make(2)
                    ->schema([
                        TextInput::make('software_brand')
                            ->label(__('Brand'))
                            ->placeholder($brandPlaceholder)
                            ->inlineLabel(),
                    ]),
            ]);
    }

    public static function getComputerSpecsSection(): Section
    {
        return Section::make(__('Computer Specs (CPU, RAM, Storage, OS & Antivirus)'))
            ->icon('heroicon-o-cpu-chip')
            ->description(__('Detailed hardware specs and antivirus software for Laptops, Desktops, and Servers.'))
            ->visible(function ($get, $record = null) {
                $hardwareTypeId = $get('hardware_type');

                if (!$hardwareTypeId && $record) {
                    $hardwareTypeId = $record->hardware?->hardware_type;
                }

                if (!$hardwareTypeId) {
                    return true;
                }

                $typeModel = \Illuminate\Support\Facades\Cache::remember(
                    "hw_type_model_{$hardwareTypeId}",
                    300,
                    fn () => \App\Models\HardwareType::find($hardwareTypeId)
                );

                if ($typeModel && !empty($typeModel->category)) {
                    return $typeModel->category === \App\Models\HardwareType::CATEGORY_COMPUTER;
                }

                $typeName = $typeModel?->hardware_type;
                if (!$typeName) {
                    return true;
                }

                $lower = strtolower($typeName);

                // Hide for non-computer devices like Monitor, Mouse, Keyboard, Printer, Tools, etc.
                if (str_contains($lower, 'monitor') || str_contains($lower, 'màn hình') || str_contains($lower, 'screen')
                    || str_contains($lower, 'mouse') || str_contains($lower, 'chuột')
                    || str_contains($lower, 'keyboard') || str_contains($lower, 'bàn phím')
                    || str_contains($lower, 'printer') || str_contains($lower, 'máy in')
                    || str_contains($lower, 'headset') || str_contains($lower, 'tai nghe')
                    || str_contains($lower, 'speaker') || str_contains($lower, 'loa')
                    || str_contains($lower, 'scanner') || str_contains($lower, 'ups')) {
                    return false;
                }

                return true;
            })
            ->schema([
                Grid::make(3)
                    ->schema([
                        TextInput::make('cpu')
                            ->label('CPU')
                            ->placeholder('Intel Core i7-13700K'),
                        TextInput::make('ram')
                            ->label('RAM')
                            ->placeholder('16GB, 32GB...')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state === null || $state === '') return;
                                $val = trim($state);
                                if (is_numeric($val)) {
                                    $set('ram', "{$val}GB");
                                }
                            })
                            ->dehydrateStateUsing(function ($state) {
                                if ($state === null || $state === '') return null;
                                $val = trim($state);
                                return is_numeric($val) ? "{$val}GB" : $val;
                            }),
                        TextInput::make('gpu')
                            ->label('GPU')
                            ->placeholder('NVIDIA RTX 4060'),
                    ]),
                Grid::make(3)
                    ->schema([
                        TextInput::make('storage_type')
                            ->label(__('Storage SSD'))
                            ->placeholder('256GB, 512GB, 1TB...')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state === null || $state === '') return;
                                $val = trim($state);
                                if (is_numeric($val)) {
                                    $num = (float)$val;
                                    if ($num >= 1000) {
                                        $tb = round($num / 1000, 2);
                                        $tbStr = (string)(intval($tb) == $tb ? intval($tb) : $tb);
                                        $set('storage_type', "{$tbStr}TB");
                                        return;
                                    }
                                    if ($num < 32) {
                                        $numStr = (string)(intval($num) == $num ? intval($num) : $num);
                                        $set('storage_type', "{$numStr}TB");
                                        return;
                                    }
                                    $numStr = (string)(intval($num) == $num ? intval($num) : $num);
                                    $set('storage_type', "{$numStr}GB");
                                }
                            })
                            ->dehydrateStateUsing(function ($state) {
                                if ($state === null || $state === '') return null;
                                $val = trim($state);
                                if (is_numeric($val)) {
                                    $num = (float)$val;
                                    if ($num >= 1000) {
                                        $tb = round($num / 1000, 2);
                                        $tbStr = (string)(intval($tb) == $tb ? intval($tb) : $tb);
                                        return "{$tbStr}TB";
                                    }
                                    if ($num < 32) {
                                        $numStr = (string)(intval($num) == $num ? intval($num) : $num);
                                        return "{$numStr}TB";
                                    }
                                    $numStr = (string)(intval($num) == $num ? intval($num) : $num);
                                    return "{$numStr}GB";
                                }
                                return $val;
                            }),
                        TextInput::make('storage_capacity')
                            ->label(__('Storage HDD'))
                            ->placeholder('1TB, 2TB, 500GB...')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state === null || $state === '') return;
                                $val = trim($state);
                                if (is_numeric($val)) {
                                    $num = (float)$val;
                                    if ($num >= 1000) {
                                        $tb = round($num / 1000, 2);
                                        $tbStr = (string)(intval($tb) == $tb ? intval($tb) : $tb);
                                        $set('storage_capacity', "{$tbStr}TB");
                                        return;
                                    }
                                    if ($num < 32) {
                                        $numStr = (string)(intval($num) == $num ? intval($num) : $num);
                                        $set('storage_capacity', "{$numStr}TB");
                                        return;
                                    }
                                    $numStr = (string)(intval($num) == $num ? intval($num) : $num);
                                    $set('storage_capacity', "{$numStr}GB");
                                }
                            })
                            ->dehydrateStateUsing(function ($state) {
                                if ($state === null || $state === '') return null;
                                $val = trim($state);
                                if (is_numeric($val)) {
                                    $num = (float)$val;
                                    if ($num >= 1000) {
                                        $tb = round($num / 1000, 2);
                                        $tbStr = (string)(intval($tb) == $tb ? intval($tb) : $tb);
                                        return "{$tbStr}TB";
                                    }
                                    if ($num < 32) {
                                        $numStr = (string)(intval($num) == $num ? intval($num) : $num);
                                        return "{$numStr}TB";
                                    }
                                    $numStr = (string)(intval($num) == $num ? intval($num) : $num);
                                    return "{$numStr}GB";
                                }
                                return $val;
                            }),
                        TextInput::make('os')
                            ->label(__('OS'))
                            ->placeholder('Windows 11 Pro'),
                    ]),
                \Filament\Forms\Components\TagsInput::make('antivirus_list')
                    ->label(__('Antivirus Software'))
                    ->placeholder(__('Type & Enter (e.g. ESET, Kaspersky, Windows Defender...)'))
                    ->suggestions([
                        'ESET',
                        'Kaspersky',
                    ])
                    ->splitKeys(['Tab', 'Enter', ','])
                    ->helperText(__('Press Enter or comma to add multiple antivirus software.'))
                    ->columnSpanFull(),
                \Filament\Forms\Components\Fieldset::make('BitLocker')
                    ->columns(3)
                    ->schema([
                        Select::make('bitlocker_status')
                            ->label(__('BitLocker Status'))
                            ->options([
                                'enabled' => __('Enabled'),
                                'disabled' => __('Disabled'),
                                'not_applicable' => __('Not Required'),
                            ])
                            ->default('disabled')
                            ->live()
                            ->native(false)
                            ->afterStateUpdated(function ($state, \Filament\Forms\Set $set, \Filament\Forms\Get $get) {
                                if ($state === 'enabled' && empty($get('bitlocker_drives'))) {
                                    $set('bitlocker_drives', [
                                        (string) \Illuminate\Support\Str::uuid() => [
                                            'drive' => 'C:',
                                            'key_id' => null,
                                            'recovery_key' => null,
                                        ],
                                    ]);
                                }
                            })
                            ->columnSpan(['default' => 3, 'md' => 1]),
                        Select::make('bitlocker_reason')
                            ->label(__('BitLocker Reason'))
                            ->placeholder(__('Select or enter reason'))
                            ->visible(fn (\Filament\Forms\Get $get) => $get('bitlocker_status') !== 'enabled')
                            ->options(function ($state) {
                                $options = [
                                    'Không hỗ trợ TPM 2.0' => 'Không hỗ trợ TPM 2.0',
                                    'Không hỗ trợ BitLocker' => 'Không hỗ trợ BitLocker',
                                    'BIOS Legacy/CSM (Cần nâng cấp UEFI/GPT)' => 'BIOS Legacy/CSM (Cần nâng cấp UEFI/GPT)',
                                    'Máy không hoạt động' => 'Máy không hoạt động',
                                    'Máy đang thanh lý / Thu hồi' => 'Máy đang thanh lý / Thu hồi',
                                    'Máy lưu kho / Dự phòng' => 'Máy lưu kho / Dự phòng',
                                    'Đang chờ IT cài đặt / nâng cấp' => 'Đang chờ IT cài đặt / nâng cấp',
                                ];
                                if ($state && !isset($options[$state])) {
                                    $options[$state] = $state;
                                }
                                return $options;
                            })
                            ->searchable()
                            ->createOptionForm([
                                TextInput::make('reason')
                                    ->label(__('Custom Reason'))
                                    ->required()
                                    ->placeholder(__('Nhập lý do tùy chỉnh...')),
                            ])
                            ->createOptionUsing(fn ($data) => $data['reason'])
                            ->columnSpan(['default' => 3, 'md' => 2]),
                        \Filament\Forms\Components\Repeater::make('bitlocker_drives')
                            ->view('filament-forms::components.repeater.simple')
                            ->label(__('BitLocker Drives & Recovery Keys'))
                            ->visible(fn (\Filament\Forms\Get $get) => $get('bitlocker_status') === 'enabled')
                            ->columnSpanFull()
                            ->defaultItems(0)
                            ->addActionLabel(__('Add Drive'))
                            ->addActionAlignment(\Filament\Support\Enums\Alignment::Start)
                            ->reorderable(false)
                            ->hintAction(
                                \Filament\Forms\Components\Actions\Action::make('quick_paste_bitlocker')
                                    ->label(__('Quick Paste'))
                                    ->icon('heroicon-o-clipboard-document-check')
                                    ->color('primary')
                                    ->visible(fn () => \App\Models\Hardware::canUserViewBitlockerKey())
                                    ->modalHeading(__('Quick Paste BitLocker Recovery Key'))
                                    ->modalDescription(__('Paste content from a Windows BitLocker Recovery Key .txt file or manage-bde output to auto-fill Key ID and Recovery Key.'))
                                    ->form(function (\Filament\Forms\Components\Repeater $component) {
                                        $existing = collect($component->getState() ?? [])
                                            ->pluck('drive')
                                            ->filter()
                                            ->map(fn ($d) => strtoupper(trim((string) $d)))
                                            ->all();
                                        $nextDrive = 'C:';
                                        foreach (['C:', 'D:', 'E:', 'F:', 'G:', 'H:', 'I:', 'J:'] as $letter) {
                                            if (!in_array($letter, $existing, true)) {
                                                $nextDrive = $letter;
                                                break;
                                            }
                                        }

                                        return [
                                            Select::make('drive')
                                                ->label(__('Drive'))
                                                ->options([
                                                    'C:' => 'C:',
                                                    'D:' => 'D:',
                                                    'E:' => 'E:',
                                                    'F:' => 'F:',
                                                    'G:' => 'G:',
                                                    'H:' => 'H:',
                                                    'I:' => 'I:',
                                                    'J:' => 'J:',
                                                ])
                                                ->default($nextDrive)
                                                ->selectablePlaceholder(false)
                                                ->required()
                                                ->native(false),
                                            Textarea::make('raw_text')
                                                ->label(__('BitLocker Text Content'))
                                                ->placeholder("Identifier: {1A2B3C4D-...}\nRecovery Key: 123456-234567-345678-456789-567890-678901-789012-890123")
                                                ->rows(5)
                                                ->required(),
                                        ];
                                    })
                                    ->action(function (array $data, \Filament\Forms\Components\Repeater $component) {
                                        $parsed = \App\Models\Hardware::parseBitlockerRawText((string) ($data['raw_text'] ?? ''));

                                        if (empty($parsed['key_id']) && empty($parsed['recovery_key'])) {
                                            Notification::make()
                                                ->warning()
                                                ->title(__('Could not detect BitLocker key'))
                                                ->body(__('No valid Key ID or 48-digit Recovery Key was found in the pasted text.'))
                                                ->send();
                                            return;
                                        }

                                        $targetDrive = $parsed['drive'] ?: \App\Models\Hardware::normalizeDriveLabel($data['drive'] ?? 'C:');
                                        $items = (array) ($component->getState() ?? []);

                                        $replaced = false;
                                        foreach ($items as $uuid => $row) {
                                            $rowKeyId = trim((string) ($row['key_id'] ?? ''));
                                            $rowRecKey = trim((string) ($row['recovery_key'] ?? ''));
                                            $rowDrive = \App\Models\Hardware::normalizeDriveLabel($row['drive'] ?? '');
                                            if ($rowKeyId === '' && $rowRecKey === '' && ($rowDrive === $targetDrive || count($items) === 1)) {
                                                $items[$uuid] = [
                                                    'drive' => $targetDrive,
                                                    'key_id' => $parsed['key_id'],
                                                    'recovery_key' => $parsed['recovery_key'],
                                                ];
                                                $replaced = true;
                                                break;
                                            }
                                        }

                                        if (!$replaced) {
                                            $items[(string) \Illuminate\Support\Str::uuid()] = [
                                                'drive' => $targetDrive,
                                                'key_id' => $parsed['key_id'],
                                                'recovery_key' => $parsed['recovery_key'],
                                            ];
                                        }

                                        $component->state($items);

                                        Notification::make()
                                            ->success()
                                            ->title(__('BitLocker key parsed'))
                                            ->body(__('Added BitLocker key for drive :drive.', ['drive' => $targetDrive]))
                                            ->send();
                                    })
                            )
                            ->schema([
                                Select::make('drive')
                                    ->hiddenLabel()
                                    ->options(function ($state) {
                                        $options = [
                                            'C:' => 'C:',
                                            'D:' => 'D:',
                                            'E:' => 'E:',
                                            'F:' => 'F:',
                                            'G:' => 'G:',
                                            'H:' => 'H:',
                                            'I:' => 'I:',
                                            'J:' => 'J:',
                                        ];
                                        if ($state && !isset($options[$state])) {
                                            $options[$state] = $state;
                                        }
                                        return $options;
                                    })
                                    ->default(function (\Filament\Forms\Get $get) {
                                        $existing = collect($get('../../bitlocker_drives') ?? [])
                                            ->pluck('drive')
                                            ->filter()
                                            ->map(fn ($d) => strtoupper(trim((string) $d)))
                                            ->all();
                                        foreach (['C:', 'D:', 'E:', 'F:', 'G:', 'H:', 'I:', 'J:'] as $letter) {
                                            if (!in_array($letter, $existing, true)) {
                                                return $letter;
                                            }
                                        }
                                        return 'C:';
                                    })
                                    ->selectablePlaceholder(false)
                                    ->required()
                                    ->columnSpan(['default' => 12, 'md' => 2]),
                                TextInput::make('key_id')
                                    ->hiddenLabel()
                                    ->placeholder(__('Key ID (optional)'))
                                    ->columnSpan(['default' => 12, 'md' => 4]),
                                TextInput::make('recovery_key')
                                    ->hiddenLabel()
                                    ->placeholder(__('48-digit recovery key'))
                                    ->password()
                                    ->revealable()
                                    ->disabled(fn () => !\App\Models\Hardware::canUserViewBitlockerKey())
                                    ->dehydrated(fn () => \App\Models\Hardware::canUserViewBitlockerKey())
                                    ->columnSpan(['default' => 12, 'md' => 6]),
                            ])
                            ->columns(12),
                    ]),
            ]);
    }
}
