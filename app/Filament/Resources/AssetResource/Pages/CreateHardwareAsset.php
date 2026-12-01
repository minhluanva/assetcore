<?php

namespace App\Filament\Resources\AssetResource\Pages;

use App\Filament\Resources\AssetResource;
use App\Filament\Resources\AssetResource\Forms\CommonFormComponents;
use App\Helpers\StatusSynchronizationHelper;
use App\Models\HardwareType;
use App\Models\Asset;
use App\Models\Hardware;
use App\Models\HardwareSoftware;
use App\Models\Purchase;
use App\Models\Lifecycle;
use App\Models\Software;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\CreateRecord;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Components\Group;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class CreateHardwareAsset extends CreateRecord
{
    protected static string $resource = AssetResource::class;
    public ?string $assetType = 'hardware';

    public ?string $brandPlaceholder = 'Dell, HP, Lenovo';

    public ?string $modelPlaceholder = 'Optiplex 7010, EliteBook 840 G7, ThinkPad X1 Carbon';

    public ?string $hardwareCategory = null;

    public function form(Form $form): Form
    {
        $allowDeptAssignment = in_array($this->hardwareCategory, [
            HardwareType::CATEGORY_MONITOR,
            HardwareType::CATEGORY_TOOL,
        ], true);
        $showTypeField = !CommonFormComponents::shouldHideSingleCategoryType($this->hardwareCategory);

        return $form
            ->schema([
                // Main content column (left side)
                Group::make()
                    ->schema([
                        CommonFormComponents::getEmployeeAssignmentSection($allowDeptAssignment, $allowDeptAssignment),

                        CommonFormComponents::getBasicDetailsSection($this->assetType, $this->brandPlaceholder, $this->modelPlaceholder, false),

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
                                            ->label(__('specifications'))
                                            ->rows($allowDeptAssignment ? 2 : 3)
                                            ->placeholder($this->hardwareCategory === HardwareType::CATEGORY_COMPUTER || $this->hardwareCategory === null
                                                ? 'Intel Core i7-12700K, 32GB RAM, 1TB NVMe SSD...'
                                                : __('Model, brand, size, capacity, notes...'))
                                            ->columnSpan(1),
                                        Textarea::make('remarks')
                                            ->label(__('remarks'))
                                            ->rows($allowDeptAssignment ? 2 : 3)
                                            ->placeholder(__('Thông tin bổ sung khác...'))
                                            ->columnSpan(1),
                                    ]),
                                CommonFormComponents::getComputerSpecsSection(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                // Sidebar column (right side)
                Group::make()
                    ->schema([
                        CommonFormComponents::getVendorSection(!$allowDeptAssignment, $allowDeptAssignment),
                        // CommonFormComponents::getPurchaseSection(),
                        CommonFormComponents::getLifecycleSection(),
                    ])
                    ->columnSpan(['lg' => 1])
            ])
            ->columns([
                'lg' => 3
            ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['asset_type'] = 'hardware';
        return $data;
    }

    protected function handleRecordCreation(array $data): Asset
    {
        Log::info("Creating Hardware Asset with data:", $data);

        return DB::transaction(function () use ($data) {
            try {
                // Kiểm tra Asset_Code đã tồn tại chưa
                if (!empty($data['Asset_Code'])) {
                    $existingAsset = Asset::where('Asset_Code', $data['Asset_Code'])->first();
                    if ($existingAsset) {
                        throw new \Exception("Asset Code '{$data['Asset_Code']}' đã tồn tại trong hệ thống. Vui lòng chọn Asset Code khác.");
                    }
                }

                // Model ID is now optional
                $modelId = $data['model_id'] ?? $data['model'] ?? null;

                // Create the main asset record
                $asset = Asset::create([
                    'asset_type' => $this->assetType,
                    'asset_status' => $data['asset_status'] ?? null,
                    'model_id' => $modelId,
                    'cost_code' => $data['cost_code'] ?? null,
                    'factory_id' => $data['factory_id'] ?? null,
                    'department' => $data['assigned_department'] ?? null,
                    'area' => $data['assigned_location'] ?? null,
                    'Asset_Code' => $data['Asset_Code'] ?? null,
                    'remarks' => $data['remarks'] ?? null,
                ]);

                Log::info("Asset created with data:", $asset->toArray());

                // Create the hardware record
                $bitlockerAttributes = Hardware::extractBitlockerAttributes(
                    $data,
                    null,
                    Hardware::canUserViewBitlockerKey()
                );

                $hardware = Hardware::create(array_merge([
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
                            HardwareSoftware::create([
                                'hardware_asset_id' => $asset->id,
                                'software_name' => trim($name),
                            ]);
                        }
                    }
                }

                // Create lifecycle record
                if (!empty($data['acquisition_date'])) {
                    Lifecycle::create([
                        'asset_id' => $asset->id,
                        'acquisition_date' => $data['acquisition_date'],
                        'retirement_date' => $data['retirement_date'] ?? null,
                    ]);
                }

                // Create purchase record if vendor is selected
                if (!empty($data['vendor_id'])) {
                    Purchase::create([
                        'asset_id' => $asset->id,
                        'purchase_order_no' => $data['purchase_order_no'] ?? null,
                        'sales_invoice_no' => $data['sales_invoice_no'] ?? null,
                        'purchase_order_date' => $data['acquisition_date'] ?? now(),
                        'purchase_order_amount' => $data['purchase_order_amount'] ?? 0,
                        'vendor_id' => $data['vendor_id'] ?? null,
                        'requestor' => $data['requestor'] ?? null,
                    ]);
                }

                // Create assignment if employee, department, or location is selected
                $hasHolder = !empty($data['manv']) || !empty($data['assigned_department']) || !empty($data['assigned_location']);
                if ($hasHolder) {
                    // Get Assignment Status by matching Asset Status value
                    $assignmentStatusId = null;
                    if (!empty($data['asset_status'])) {
                        $assignmentStatusId = StatusSynchronizationHelper::findOrCreateAssignmentStatusByAssetStatus($data['asset_status']);
                    } else {
                        // Fallback to "Active" status if no asset_status is set
                        $activeStatus = \App\Models\AssignmentStatus::findByEnglishName('Active');
                        $assignmentStatusId = $activeStatus ? $activeStatus->id : 3;
                    }

                    $assignedDept = $data['assigned_department'] ?? null;
                    if (empty($assignedDept) && !empty($data['manv'])) {
                        $assignedDept = \App\Models\User::where('manv', $data['manv'])->value('department');
                    }

                    $assignment = \App\Models\Assignment::create([
                        'asset_id' => $asset->id,
                        'employee_id' => $data['manv'] ?? null,
                        'assigned_department' => $assignedDept,
                        'assigned_location' => $data['assigned_location'] ?? null,
                        'assignment_status' => $assignmentStatusId,
                        'start_date' => $data['acquisition_date'] ?? now(),
                        'end_date' => null, // No end date for immediate assignment
                    ]);

                    // Sync Asset Status with Assignment Status for the most recent assignment
                    StatusSynchronizationHelper::syncAssetStatusFromAssignment($assignment);
                }

                return $asset;
            } catch (\Exception $e) {
                Log::error('Error in handleRecordCreation: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString(),
                    'data' => $data
                ]);
                
                \Filament\Notifications\Notification::make()
                    ->danger()
                    ->title('Lỗi Tạo Asset')
                    ->body('Lỗi: ' . $e->getMessage())
                    ->send();
                
                throw $e;
            }
        });
    }

    protected function getCreatedNotification(): ?Notification
    {
        $recipient = \Filament\Facades\Filament::auth()->user();

        return Notification::make()
            ->success()
            ->title('Hardware Asset Created')
            ->body(function() {
                $assetName = $this->record->asset ?? 'Asset';
                $code = $this->record->Asset_Code ?? '';
                
                if ($code && !str_contains($assetName, $code)) {
                    return Str::markdown("$assetName ($code) has been created");
                }
                
                return Str::markdown("$assetName has been created");
            })
            ->color('success')
            ->sendToDatabase($recipient);
    }


    protected function getRedirectUrl(): string
    {
        return AssetResource::getUrl('index');
    }
}
