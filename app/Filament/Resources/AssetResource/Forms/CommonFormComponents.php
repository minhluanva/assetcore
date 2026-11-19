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
    public static function getBasicDetailsSection($assetType, $brandPlaceholder, $modelPlaceholder): Section
    {
        // For software, use a simpler brand-only workflow
        if ($assetType === 'software') {
            return static::getSoftwareBrandSection($brandPlaceholder);
        }

        // For hardware and peripherals, use a simplified workflow without brand/model
        return Section::make(__('Asset Details'))
            ->icon('heroicon-o-clipboard-document-list')
            ->schema([
                Grid::make(3)
                    ->schema([
                        TextInput::make('asset_type')
                            ->label(__('Loại Tài sản'))
                            ->required()
                            ->default($assetType)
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

    public static function getVendorSection(): Section
    {
        return Section::make(__('Vendor Information'))
            ->icon('heroicon-o-building-office')
            ->schema([
                Select::make('vendor_id')
                    ->label(__('Vendor'))
                    ->options(fn() => \App\Models\Vendor::pluck('name', 'id'))
                    ->required()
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

    public static function getHardwareTypeSelect(): Select
    {
        return Select::make('hardware_type')
            ->label(__('Hardware Type'))
            ->options(fn() => HardwareType::pluck('hardware_type', 'id'))
            ->required()
            ->createOptionForm([
                TextInput::make('hardware_type')
                    ->label(__('Hardware Type'))
                    ->required()
                    ->placeholder(__('Desktop, Laptop, Server')),
                TextInput::make('default_lifecycle')
                    ->label(__('Default Lifecycle (Years)'))
                    ->numeric()
                    ->default(8),
            ])
            ->createOptionUsing(function ($data) {
                $hardwareType = HardwareType::create([
                    'hardware_type' => $data['hardware_type'],
                    'default_lifecycle' => $data['default_lifecycle'] ?? 8,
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

    public static function getEmployeeAssignmentSection(): Section
    {
        return Section::make(__('Employee Assignment'))
            ->icon('heroicon-o-user')
            ->description(__('Optionally assign this asset to an employee immediately'))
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
                            ->afterStateUpdated(function ($state, callable $set) {
                                // Đã gỡ bỏ logic ép buộc trạng thái theo User để người dùng tự chọn Maintenance/Disposing
                    
                            })
                            ->inlineLabel(),
                    ]),
            ])
            ->collapsible()
            ->collapsed();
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

                $typeName = \Illuminate\Support\Facades\Cache::remember(
                    "hw_type_name_{$hardwareTypeId}",
                    300,
                    fn () => \App\Models\HardwareType::find($hardwareTypeId)?->hardware_type
                );

                if (!$typeName) return true;

                $lower = strtolower($typeName);

                // Hide for non-computer devices like Monitor, Mouse, Keyboard, Printer, etc.
                if (str_contains($lower, 'monitor') || str_contains($lower, 'màn hình') || str_contains($lower, 'screen')
                    || str_contains($lower, 'mouse') || str_contains($lower, 'chuột')
                    || str_contains($lower, 'keyboard') || str_contains($lower, 'bàn phím')
                    || str_contains($lower, 'printer') || str_contains($lower, 'máy in')
                    || str_contains($lower, 'headset') || str_contains($lower, 'tai nghe')
                    || str_contains($lower, 'speaker') || str_contains($lower, 'loa')) {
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
                Grid::make(4)
                    ->schema([
                        Select::make('bitlocker_status')
                            ->label(__('BitLocker Status'))
                            ->options([
                                'enabled' => __('Enabled'),
                                'disabled' => __('Disabled'),
                            ])
                            ->default('disabled')
                            ->native(false),
                        TextInput::make('bitlocker_key_id')
                            ->label(__('BitLocker Key ID'))
                            ->placeholder('e.g. {1A2B3C4D-5E6F...}'),
                        TextInput::make('bitlocker_recovery_key')
                            ->label(__('BitLocker Recovery Key'))
                            ->placeholder(__('48-digit recovery key'))
                            ->password()
                            ->revealable()
                            ->disabled(fn () => !auth()->user()?->can('viewBitlockerKey', \App\Models\Hardware::class) && !auth()->user()?->hasRole('super_admin')),
                        Select::make('bitlocker_reason')
                            ->label(__('BitLocker Reason'))
                            ->placeholder(__('Select or enter reason'))
                            ->options(function ($state) {
                                $options = [
                                    'Không hỗ trợ TPM 2.0' => 'Không hỗ trợ TPM 2.0',
                                    'Không hỗ trợ BitLocker' => 'Không hỗ trợ BitLocker',
                                    'BIOS Legacy/CSM (Cần nâng cấp UEFI/GPT)' => 'BIOS Legacy/CSM (Cần nâng cấp UEFI/GPT)',
                                    'Máy không hoạt đông' => 'Máy không hoạt động',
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
                            ->createOptionUsing(fn ($data) => $data['reason']),
                    ]),
            ]);
    }
}
