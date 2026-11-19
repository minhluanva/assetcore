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

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                // Main content column (left side)
                Group::make()
                    ->schema([
                        CommonFormComponents::getEmployeeAssignmentSection(),

                        CommonFormComponents::getBasicDetailsSection($this->assetType, $this->brandPlaceholder, $this->modelPlaceholder),

                        Section::make('Hardware Details')
                            ->icon('heroicon-o-computer-desktop')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Select::make('hardware_type')
                                            ->label('Hardware Type')
                                            ->options(fn() => HardwareType::pluck('hardware_type', 'id'))
                                            ->required()
                                            ->live()
                                            ->createOptionForm([
                                                TextInput::make('hardware_type')
                                                    ->required()
                                                    ->placeholder('Desktop, Laptop, Server'),
                                            ])
                                            ->createOptionUsing(function ($data) {
                                                $hardwareType = HardwareType::create(['hardware_type' => $data['hardware_type']]);

                                                Notification::make()
                                                    ->title('Record Created')
                                                    ->body("Hardware Type {$hardwareType->hardware_type} has been created.")
                                                    ->success()
                                                    ->send();

                                                return $hardwareType->id;
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->inlineLabel(),
                                        TextInput::make('IS_Code')
                                            ->label('IS Code')
                                            ->required()
                                            ->placeholder('SN123456789')
                                            ->inlineLabel(),
                                    ]),
                                Grid::make(2)
                                    ->schema([
                                        Textarea::make('specifications')
                                            ->label(__('specifications'))
                                            ->rows(3)
                                            ->placeholder('Intel Core i7-12700K, 32GB RAM, 1TB NVMe SSD...')
                                            ->columnSpan(1),
                                        Textarea::make('remarks')
                                            ->label(__('remarks'))
                                            ->rows(3)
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
                        CommonFormComponents::getVendorSection(),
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
                    'Asset_Code' => $data['Asset_Code'] ?? null,
                    'remarks' => $data['remarks'] ?? null,
                ]);

                Log::info("Asset created with data:", $asset->toArray());

                // Create the hardware record
                $hardware = Hardware::create([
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
                    'bitlocker_status' => $data['bitlocker_status'] ?? null,
                    'bitlocker_key_id' => $data['bitlocker_key_id'] ?? null,
                    'bitlocker_recovery_key' => $data['bitlocker_recovery_key'] ?? null,
                    'bitlocker_reason' => $data['bitlocker_reason'] ?? null,
                ]);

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

                // Create purchase record if purchase data exists
                if (!empty($data['purchase_order_no']) || !empty($data['vendor_id'])) {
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

                // Create assignment if user is selected
                if (!empty($data['manv'])) {
                    // Get Assignment Status by matching Asset Status value
                    $assignmentStatusId = null;
                    if (!empty($data['asset_status'])) {
                        $assignmentStatusId = StatusSynchronizationHelper::findOrCreateAssignmentStatusByAssetStatus($data['asset_status']);
                    } else {
                        // Fallback to "Active" status if no asset_status is set
                        $activeStatus = \App\Models\AssignmentStatus::findByEnglishName('Active');
                        $assignmentStatusId = $activeStatus ? $activeStatus->id : 3;
                    }

                    $assignment = \App\Models\Assignment::create([
                        'asset_id' => $asset->id,
                        'employee_id' => $data['manv'],
                        'assignment_status' => $assignmentStatusId,
                        'start_date' => $data['acquisition_date'],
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
