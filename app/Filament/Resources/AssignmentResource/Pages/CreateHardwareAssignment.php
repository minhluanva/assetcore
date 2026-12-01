<?php

namespace App\Filament\Resources\AssignmentResource\Pages;

use App\Filament\Resources\AssignmentResource;
use App\Filament\Resources\AssetResource\Forms\CommonFormComponents;
use App\Helpers\StatusSynchronizationHelper;
use App\Models\HardwareType;
use App\Models\Asset;
use App\Models\Hardware;
use App\Models\Purchase;
use App\Models\Lifecycle;
use App\Models\Assignment;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\CreateRecord;
use Filament\Forms\Form;
use Filament\Forms\Components\Group;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class CreateHardwareAssignment extends CreateRecord
{
    protected static string $resource = AssignmentResource::class;

    public ?string $assetType = 'hardware';
    public ?string $hardwareCategory = HardwareType::CATEGORY_COMPUTER;

    public function form(Form $form): Form
    {
        $allowDept = in_array($this->hardwareCategory, [
            HardwareType::CATEGORY_MONITOR,
            HardwareType::CATEGORY_TOOL,
        ], true);
        $showTypeField = !CommonFormComponents::shouldHideSingleCategoryType($this->hardwareCategory);

        return $form
            ->schema([
                // Main content column (left side)
                Group::make()
                    ->schema([
                        Section::make($allowDept ? __('Employee / Department Assignment') : __('User Assignment'))
                            ->icon('heroicon-o-user')
                            ->description($allowDept
                                ? __('Assign to an employee, or directly to a department / area for shared equipment.')
                                : null)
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
                                            ->inlineLabel(),
                                        \Filament\Forms\Components\DatePicker::make('assignment_date')
                                            ->label(__('Assignment Date'))
                                            ->native(false)
                                            ->displayFormat(__('date_format'))
                                            ->default(now())
                                            ->required()
                                            ->inlineLabel(),
                                        TextInput::make('assigned_department')
                                            ->label(__('Assigned Department'))
                                            ->placeholder(__('e.g., Carseat, Airbag, Office, MIC...'))
                                            ->datalist(fn () => CommonFormComponents::getDepartmentDatalistOptions())
                                            ->visible($allowDept)
                                            ->inlineLabel(),
                                        TextInput::make('assigned_location')
                                            ->label(__('Area / Position / Line'))
                                            ->placeholder(__('e.g., Line 1, QC Desk, Meeting Room...'))
                                            ->visible($allowDept)
                                            ->inlineLabel(),
                                    ]),
                            ]),

                        CommonFormComponents::getBasicDetailsSection($this->assetType, 'Dell, HP, Lenovo', 'Optiplex 7010, EliteBook 840 G7', false),

                        Section::make(__('Hardware Details'))
                            ->icon('heroicon-o-computer-desktop')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        CommonFormComponents::getHardwareTypeField($this->hardwareCategory),
                                        TextInput::make('IS_Code')
                                            ->label('IS Code')
                                            ->required()
                                            ->placeholder('SN123456789')
                                            ->columnSpan($showTypeField ? 1 : 2)
                                            ->inlineLabel(),
                                    ]),
                                Grid::make(2)
                                    ->schema([
                                        Textarea::make('specifications')
                                            ->label(__('Specifications'))
                                            ->rows($allowDept ? 2 : 3)
                                            ->placeholder($this->hardwareCategory === HardwareType::CATEGORY_COMPUTER
                                                ? 'Intel Core i7, 16GB RAM, 512GB SSD...'
                                                : __('Model, brand, size, capacity, notes...'))
                                            ->columnSpan(1),
                                        Textarea::make('remarks')
                                            ->label(__('Remarks'))
                                            ->rows($allowDept ? 2 : 3)
                                            ->placeholder(__('Additional information...'))
                                            ->columnSpan(1),
                                    ]),
                                CommonFormComponents::getComputerSpecsSection(),
                                ]),
                        ])
                        ->columnSpan(['lg' => 2]),

                // Sidebar column (right side)
                Group::make()
                    ->schema([
                        CommonFormComponents::getVendorSection(!$allowDept, $allowDept),
                        // CommonFormComponents::getPurchaseSection(),
                        CommonFormComponents::getLifecycleSection(),
                    ])
                    ->columnSpan(['lg' => 1])
            ])
            ->columns([
                'lg' => 3
            ]);
    }

    protected function handleRecordCreation(array $data): Assignment
    {
        return DB::transaction(function () use ($data) {
            // 1. Create Asset
            $asset = Asset::create([
                'asset_type' => 'hardware',
                'asset_status' => $data['asset_status'] ?? 1,
                'model_id' => $data['model_id'] ?? null,
                'cost_code' => $data['cost_code'] ?? null,
                'factory_id' => $data['factory_id'] ?? null,
                'department' => $data['assigned_department'] ?? null,
                'area' => $data['assigned_location'] ?? null,
                'Asset_Code' => $data['Asset_Code'] ?? null,
                'remarks' => $data['remarks'] ?? null,
            ]);

            // 2. Create Hardware details
            $bitlockerAttributes = Hardware::extractBitlockerAttributes(
                $data,
                null,
                Hardware::canUserViewBitlockerKey()
            );

            Hardware::create(array_merge([
                'asset_id' => $asset->id,
                'hardware_type' => $data['hardware_type'],
                'IS_Code' => $data['IS_Code'],
                'Asset_Code' => $data['Asset_Code'] ?? null,
                'specifications' => $data['specifications'] ?? null,
                'cpu' => $data['cpu'] ?? null,
                'ram' => $data['ram'] ?? null,
                'storage_type' => $data['storage_type'] ?? null,
                'storage_capacity' => $data['storage_capacity'] ?? null,
                'gpu' => $data['gpu'] ?? null,
                'os' => $data['os'] ?? null,
                'warranty_expiration' => $data['retirement_date'] ?? null,
                'remarks' => $data['remarks'] ?? null,
            ], $bitlockerAttributes));

            // Save antivirus software list if provided
            if (!empty($data['antivirus_list'])) {
                foreach ((array) $data['antivirus_list'] as $name) {
                    if (!empty($name)) {
                        \App\Models\HardwareSoftware::create([
                            'hardware_asset_id' => $asset->id,
                            'software_name' => trim($name),
                        ]);
                    }
                }
            }

            // 3. Create Lifecycle & Purchase
            if (!empty($data['acquisition_date'])) {
                Lifecycle::create([
                    'asset_id' => $asset->id,
                    'acquisition_date' => $data['acquisition_date'],
                    'retirement_date' => $data['retirement_date'] ?? null,
                ]);
            }

            if (!empty($data['vendor_id'])) {
                Purchase::create([
                    'asset_id' => $asset->id,
                    'purchase_order_date' => $data['acquisition_date'] ?? now(),
                    'purchase_order_amount' => $data['purchase_order_amount'] ?? 0,
                    'vendor_id' => $data['vendor_id'],
                    'requestor' => $data['requestor'] ?? null,
                ]);
            }

            // 4. Create Assignment (either to employee, department/location, or stock placeholder if none given)
            $assignedDept = $data['assigned_department'] ?? null;
            if (empty($assignedDept) && !empty($data['manv'])) {
                $assignedDept = \App\Models\User::where('manv', $data['manv'])->value('department');
            }

            $hasHolder = !empty($data['manv']) || !empty($assignedDept) || !empty($data['assigned_location']);
            $inactiveStatusId = \App\Models\AssignmentStatus::findByEnglishName('Inactive')?->id ?? 2;
            $activeStatusId = \App\Models\AssignmentStatus::findByEnglishName('Active')?->id ?? 1;

            $assignment = Assignment::create([
                'asset_id' => $asset->id,
                'employee_id' => $data['manv'] ?? null,
                'assigned_department' => $assignedDept,
                'assigned_location' => $data['assigned_location'] ?? null,
                'assignment_status' => $hasHolder ? $activeStatusId : $inactiveStatusId,
                'start_date' => $data['assignment_date'] ?? now(),
                'end_date' => null,
            ]);

            \App\Helpers\AssetStatusResolver::sync($asset->fresh());

            return $assignment;
        });
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
