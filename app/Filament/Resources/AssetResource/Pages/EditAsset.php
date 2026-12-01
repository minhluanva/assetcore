<?php

namespace App\Filament\Resources\AssetResource\Pages;

use App\Filament\Resources\AssetResource;
use App\Helpers\AssetStatusResolver;
use App\Models\AssetStatus;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use App\Models\Hardware;
use App\Models\HardwareSoftware;
use App\Models\Software;
use Filament\Forms;
use Filament\Forms\Form;

class EditAsset extends EditRecord
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('upgrade_asset')
                ->label(__('Upgrade Asset'))
                ->icon('heroicon-o-arrow-up-circle')
                ->color('primary')
                ->visible(fn() => $this->record->asset_type === 'hardware' && ($this->record->hardware?->isComputer() ?? true))
                ->form(function () {
                    $hardware = $this->record->hardware;

                    $formatSpecValue = function ($comp, $val) {
                        if ($val === null || $val === '') return null;
                        $val = trim($val);
                        if (!is_numeric($val)) return $val;
                        $num = (float)$val;
                        if ($comp === 'ram') return "{$val}GB";
                        if ($comp === 'storage_type' || $comp === 'storage_capacity') {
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
                    };

                    return [
                        Forms\Components\Textarea::make('issue_description')
                            ->label(__('Upgrade Notes / Reason'))
                            ->placeholder(__('Enter notes about this upgrade (e.g. Replaced 8GB RAM with 16GB)...'))
                            ->rows(2)
                            ->required(),

                        Forms\Components\Repeater::make('upgrade_details')
                            ->label(__('Components to Upgrade'))
                            ->schema([
                                Forms\Components\Select::make('component')
                                    ->label(__('Component'))
                                    ->options(\App\Models\TicketUpgradeDetail::componentOptions())
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, Forms\Set $set) use ($hardware, $formatSpecValue) {
                                        if ($hardware && $state) {
                                            $raw = (string) ($hardware->{$state} ?? '');
                                            $set('current_value', $formatSpecValue($state, $raw) ?? '');
                                        }
                                    }),

                                Forms\Components\TextInput::make('current_value')
                                    ->label(__('Current Spec'))
                                    ->default(function (Forms\Get $get) use ($hardware, $formatSpecValue) {
                                        $comp = $get('component');
                                        $raw = (string) ($hardware?->{$comp} ?? '');
                                        return $formatSpecValue($comp, $raw) ?? '';
                                    })
                                    ->readOnly(),

                                Forms\Components\TextInput::make('new_value')
                                    ->label(__('New Spec (After Upgrade)'))
                                    ->required()
                                    ->placeholder(__('e.g. 16GB, 512GB, 1TB...'))
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) use ($formatSpecValue) {
                                        if ($state === null || $state === '') return;
                                        $comp = $get('component');
                                        $formatted = $formatSpecValue($comp, $state);
                                        if ($formatted) {
                                            $set('new_value', $formatted);
                                        }
                                    }),
                            ])
                            ->columns(3)
                            ->defaultItems(1)
                            ->required(),

                        Forms\Components\Toggle::make('send_notification')
                            ->label(__('Send Confirmation Email to Assigned User?'))
                            ->default(true)
                            ->helperText(__('Ask for confirmation: If enabled, an email notification will be sent to the user currently holding this device notifying them of the upgrade.')),
                    ];
                })
                ->action(function (array $data) {
                    $hardware = $this->record->hardware;
                    $assignedUser = $this->record->currentAssignment?->user;
                    $userId = $assignedUser?->id ?? auth()->id();

                    $formatSpecValue = function ($comp, $val) {
                        if ($val === null || $val === '') return null;
                        $val = trim($val);
                        if (!is_numeric($val)) return $val;
                        $num = (float)$val;
                        if ($comp === 'ram') return "{$val}GB";
                        if ($comp === 'storage_type' || $comp === 'storage_capacity') {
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
                    };

                    // 1. Create Resolved ticket record for audit log history
                    $ticket = \App\Models\SupportTicket::create([
                        'type' => 'upgrade',
                        'user_id' => $userId,
                        'asset_id' => $this->record->id,
                        'assigned_to' => auth()->id(),
                        'priority' => 'Medium',
                        'status' => 'Resolved',
                        'resolved_at' => now(),
                        'issue_description' => $data['issue_description'],
                        'resolution_notes' => __('Directly upgraded via Edit form.'),
                        'mail_sent' => false,
                    ]);

                    // 2. Process details & update hardware specs immediately
                    $componentToColumn = [
                        'cpu' => 'cpu',
                        'ram' => 'ram',
                        'storage_type' => 'storage_type',
                        'storage_capacity' => 'storage_capacity',
                        'gpu' => 'gpu',
                        'os' => 'os',
                    ];

                    $upgradedList = [];

                    foreach ($data['upgrade_details'] as $detail) {
                        $comp = $detail['component'];
                        $currentVal = $detail['current_value'] ?? null;
                        $newVal = $formatSpecValue($comp, $detail['new_value']) ?? trim($detail['new_value']);

                        $ticket->upgradeDetails()->create([
                            'component' => $comp,
                            'current_value' => $currentVal,
                            'requested_value' => $newVal,
                            'approved_value' => $newVal,
                        ]);

                        $upgradedList[] = strtoupper($comp) . ": {$newVal}";

                        if ($hardware) {
                            $column = $componentToColumn[$comp] ?? null;
                            if ($column && in_array($column, $hardware->getFillable())) {
                                $hardware->{$column} = $newVal;
                            }

                            if (!empty($currentVal) && !empty($hardware->specifications)) {
                                $hardware->specifications = str_ireplace($currentVal, $newVal, $hardware->specifications);
                            }
                        }
                    }

                    if ($hardware) {
                        $hardware->save();
                    }

                    // 3. Send confirmation email if toggle is enabled
                    if (!empty($data['send_notification']) && $assignedUser && $assignedUser->email) {
                        try {
                            $assignedUser->notify(new \App\Notifications\FlexibleNotification([
                                'via' => ['mail'],
                                'title' => __('Asset Hardware Upgraded'),
                                'message' => __('Your assigned device (:code - :name) has been upgraded with new hardware specs: :specs.', [
                                    'code' => $this->record->Asset_Code ?? 'N/A',
                                    'name' => $this->record->asset ?? 'Device',
                                    'specs' => implode(', ', $upgradedList),
                                ]),
                                'actionLabel' => __('View Details'),
                                'actionUrl' => url('/user/support-tickets'),
                                'type' => 'info',
                            ]));
                            $ticket->update(['mail_sent' => true]);
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::error("Failed sending upgrade confirmation email to user {$assignedUser->id}: " . $e->getMessage());
                        }
                    }

                    \Filament\Notifications\Notification::make()
                        ->title(__('Asset Upgraded Successfully'))
                        ->body(__('New hardware specs applied and history logged in Ticket #:id.', ['id' => $ticket->id]))
                        ->success()
                        ->send();
                }),

            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Common data mutation for all asset types
        $data = $this->mutateCommonData($data);

        // Asset type specific mutations
        switch ($this->record->asset_type) {
            case 'hardware':
                $data = $this->mutateHardwareData($data);
                break;
            case 'software':
                $data = $this->mutateSoftwareData($data);
                break;
            case 'peripherals':
                $data = $this->mutatePeripheralsData($data);
                break;
        }

        // Purchase data mutation
        $data = $this->mutatePurchaseData($data);

        return $data;
    }

    protected function mutateCommonData(array $data): array
    {
        $purchase = $this->record->purchases()->first();
        $openAssignment = $this->record->assignments()->whereNull('end_date')->latest('id')->first();

        return array_merge($data, [
            'asset_type' => $this->record->asset_type ?? null,
            'asset_status' => $this->record->asset_status ?? null,
            'factory_id' => $this->record->factory_id ?? null,
            'brand' => $this->record->model?->brand?->name ?? null,
            'brand_display' => $this->record->model?->brand?->name ?? null,
            'model' => $this->record->model?->id ?? null,
            'cost_code' => $this->record->costCode?->id ?? null,
            'Asset_Code' => $this->record->Asset_Code ?? null,
            'acquisition_date' => $this->record->lifecycle?->acquisition_date ?? null,
            'retirement_date' => $this->record->lifecycle?->retirement_date ?? null,
            'vendor_id' => $purchase?->vendor_id,
            'purchase_order_no' => $purchase?->purchase_order_no,
            'sales_invoice_no' => $purchase?->sales_invoice_no,
            'purchase_order_date' => $this->record->lifecycle?->acquisition_date ?? null,
            'purchase_order_amount' => $purchase?->purchase_order_amount,
            'requestor' => $purchase?->requestor,
            'manv' => $openAssignment?->employee_id,
            'assigned_department' => $openAssignment?->assigned_department ?? $this->record->department,
            'assigned_location' => $openAssignment?->assigned_location ?? $this->record->area,
        ]);
    }

    protected function mutateHardwareData(array $data): array
    {
        $hardware = $this->record->hardware;

        if ($hardware) {
            $data['hardware_type'] = $hardware->hardware_type;
            $data['IS_Code'] = $hardware->IS_Code;
            $data['specifications'] = $hardware->specifications;
            $data['cpu'] = $hardware->cpu;
            $data['ram'] = $hardware->ram;
            $data['storage_type'] = $hardware->storage_type;
            $data['storage_capacity'] = $hardware->storage_capacity;
            $data['gpu'] = $hardware->gpu;
            $data['os'] = $hardware->os;
            $data['accessories'] = $hardware->accessories;
            $data['mac_address'] = $hardware->mac_address;
            $data['warranty_expiration'] = $this->record->lifecycle?->retirement_date ?? null;
            $data['antivirus_list'] = $hardware->installedSoftwareRecords()
                ->pluck('software_name')
                ->filter()
                ->values()
                ->toArray();

            $canViewBitlockerKey = Hardware::canUserViewBitlockerKey();
            $normalizedDrives = $hardware->getNormalizedBitlockerDrives();
            $data['bitlocker_status'] = $hardware->bitlocker_status;
            $data['bitlocker_reason'] = $hardware->bitlocker_reason;
            $data['bitlocker_drives'] = array_map(function (array $item) use ($canViewBitlockerKey) {
                return [
                    'drive' => $item['drive'] ?? 'C:',
                    'key_id' => $item['key_id'] ?? null,
                    'recovery_key' => $canViewBitlockerKey ? ($item['recovery_key'] ?? null) : null,
                ];
            }, $normalizedDrives);
        }

        return $data;
    }

    protected function mutateSoftwareData(array $data): array
    {
        $software = $this->record->software;

        if ($software) {
            $data['software_type'] = $software->software_type;
            $data['license_type'] = $software->license_type;
            $data['version'] = $software->version;
            $data['license_key'] = $software->license_key;
        }

        // For software, set the brand name directly (not the model)
        $data['software_brand'] = $this->record->model?->brand?->name ?? null;

        return $data;
    }

    protected function mutatePeripheralsData(array $data): array
    {
        $peripheral = $this->record->peripherals;

        if ($peripheral) {
            $data['peripherals_type'] = $peripheral->peripherals_type;
            $data['specifications'] = $peripheral->specifications;
            $data['warranty_expiration'] = $this->record->lifecycle?->retirement_date ?? null;
        }

        return $data;
    }

    protected function mutatePurchaseData(array $data): array
    {
        $purchase = $this->record->purchase;

        if ($purchase) {
            $data['purchase_order_no'] = $purchase->purchase_order_no;
            $data['sales_invoice_no'] = $purchase->sales_invoice_no;
            $data['purchase_order_date'] = $this->record->lifecycle?->acquisition_date;
            $data['purchase_order_amount'] = $purchase->purchase_order_amount;
            $data['requestor'] = $purchase->requestor;
        }

        return $data;
    }

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        return DB::transaction(function () use ($record, $data) {
            // Capture original asset_status before update for comparison
            $originalAssetStatus = $record->asset_status;

            // For software assets, handle the software_brand field
            $modelId = $data['model'] ?? null;
            if ($record->asset_type === 'software' && !empty($data['software_brand'])) {
                $modelId = $this->createSoftwareBrandModel($data['software_brand']);
            }

            $requestedStatus = AssetStatus::find($data['asset_status'] ?? null);
            $isManualOverride = $requestedStatus
                && in_array($requestedStatus->asset_status, AssetStatusResolver::manualStatusNames(), true);

            // Cập nhật thông tin: Nếu ô nào trống thì giữ nguyên giá trị cũ, không xóa
            $record->update([
                'asset_status' => $isManualOverride ? $requestedStatus->id : $record->asset_status,
                'model_id' => $modelId ?? $record->model_id,
                'cost_code' => $data['cost_code'] ?? $record->cost_code,
                'factory_id' => array_key_exists('factory_id', $data) ? $data['factory_id'] : $record->factory_id,
                'department' => array_key_exists('assigned_department', $data) ? $data['assigned_department'] : $record->department,
                'area' => array_key_exists('assigned_location', $data) ? $data['assigned_location'] : $record->area,
                'Asset_Code' => array_key_exists('Asset_Code', $data) ? $data['Asset_Code'] : $record->Asset_Code,
                'remarks' => array_key_exists('remarks', $data) ? $data['remarks'] : $record->remarks,
            ]);

            // Update type-specific data
            switch ($record->asset_type) {
                case 'hardware':
                    $this->updateHardwareData($record, $data);
                    break;
                case 'software':
                    $this->updateSoftwareData($record, $data);
                    break;
                case 'peripherals':
                    $this->updatePeripheralsData($record, $data);
                    break;
            }

            // Update lifecycle data only when acquisition_date is provided (lifecycles.acquisition_date is NOT NULL)
            if (!empty($data['acquisition_date'])) {
                $record->lifecycle()->updateOrCreate(
                    ['asset_id' => $record->id],
                    [
                        'acquisition_date' => $data['acquisition_date'],
                        'retirement_date' => $data['retirement_date'] ?? null,
                    ]
                );
            }

            // Update purchase data only when vendor is provided (purchases.vendor_id is NOT NULL)
            if (!empty($data['vendor_id'])) {
                $record->purchases()->updateOrCreate(
                    ['asset_id' => $record->id],
                    [
                        // 'purchase_order_no' => $data['purchase_order_no'],
                        // 'sales_invoice_no' => $data['sales_invoice_no'],
                        'purchase_order_date' => $data['acquisition_date'] ?? now(),
                        // 'purchase_order_amount' => $data['purchase_order_amount'],
                        'vendor_id' => $data['vendor_id'],
                        'requestor' => $data['requestor'] ?? null,
                    ]
                );
            }

            // Create or update assignment if user, department, or location is provided
            $hasHolder = !empty($data['manv']) || !empty($data['assigned_department']) || !empty($data['assigned_location']);
            if ($hasHolder) {
                $assignmentStatusId = 1;
                $manv = $data['manv'] ?? null;
                $assignedDept = $data['assigned_department'] ?? null;
                $assignedLoc = $data['assigned_location'] ?? null;

                if (empty($assignedDept) && !empty($manv)) {
                    $assignedDept = \App\Models\User::where('manv', $manv)->value('department');
                }

                // Lấy lần gán hiện tại
                $currentAssignment = \App\Models\Assignment::where('asset_id', $record->id)
                    ->whereNull('end_date')
                    ->orderBy('id', 'desc')
                    ->first();

                if ($currentAssignment && $currentAssignment->employee_id !== $manv && ($manv !== null || $currentAssignment->employee_id !== null)) {
                    // Đổi người dùng -> Đóng assignment cũ, tạo mới
                    $currentAssignment->update([
                        'end_date' => now(),
                        'assignment_status' => 2, // Inactive
                    ]);

                    \App\Models\Assignment::create([
                        'asset_id' => $record->id,
                        'employee_id' => $manv,
                        'assigned_department' => $assignedDept,
                        'assigned_location' => $assignedLoc,
                        'assignment_status' => $assignmentStatusId,
                        'start_date' => $data['acquisition_date'] ?? now(),
                        'end_date' => null,
                        'remarks' => __('Transferred via Edit Form'),
                    ]);
                } elseif ($currentAssignment) {
                    // Vẫn là người cũ / khu vực cũ -> Cập nhật thông tin
                    $currentAssignment->update([
                        'assigned_department' => $assignedDept,
                        'assigned_location' => $assignedLoc,
                        'assignment_status' => $assignmentStatusId,
                        'start_date' => $data['acquisition_date'] ?? $currentAssignment->start_date,
                    ]);
                } else {
                    // Chưa gán cho ai -> Tạo mới
                    \App\Models\Assignment::create([
                        'asset_id' => $record->id,
                        'employee_id' => $manv,
                        'assigned_department' => $assignedDept,
                        'assigned_location' => $assignedLoc,
                        'assignment_status' => $assignmentStatusId,
                        'start_date' => $data['acquisition_date'] ?? now(),
                        'end_date' => null,
                    ]);
                }
            } else {
                // Nếu manv & dept & location đều TRỐNG -> Kết thúc lần gán hiện tại của tài sản này
                \App\Models\Assignment::where('asset_id', $record->id)
                    ->whereNull('end_date')
                    ->update(['end_date' => now(), 'assignment_status' => 2]); // 2 là Inactive/Returned
            }

            if (!$isManualOverride) {
                AssetStatusResolver::sync($record->fresh());
            }

            return $record;
        });
    }

    protected function updateHardwareData($record, array $data): void
    {
        $hardware = $record->hardware;
        $oldBitlocker = [
            'status' => $hardware?->bitlocker_status,
            'drives' => $hardware?->getBitlockerDrivesSummary(),
            'reason' => $hardware?->bitlocker_reason,
        ];

        $bitlockerAttributes = Hardware::extractBitlockerAttributes(
            $data,
            $hardware,
            Hardware::canUserViewBitlockerKey()
        );

        $updatedHardware = $record->hardware()->updateOrCreate(
            ['asset_id' => $record->id],
            array_merge([
                'hardware_type' => array_key_exists('hardware_type', $data) ? $data['hardware_type'] : ($hardware->hardware_type ?? null),
                'IS_Code' => array_key_exists('IS_Code', $data) ? $data['IS_Code'] : ($hardware->IS_Code ?? null),
                'Asset_Code' => array_key_exists('Asset_Code', $data) ? $data['Asset_Code'] : ($hardware->Asset_Code ?? null),
                'specifications' => array_key_exists('specifications', $data) ? $data['specifications'] : ($hardware->specifications ?? null),
                'cpu' => array_key_exists('cpu', $data) ? $data['cpu'] : ($hardware->cpu ?? null),
                'ram' => array_key_exists('ram', $data) ? $data['ram'] : ($hardware->ram ?? null),
                'storage_type' => array_key_exists('storage_type', $data) ? $data['storage_type'] : ($hardware->storage_type ?? null),
                'storage_capacity' => array_key_exists('storage_capacity', $data) ? $data['storage_capacity'] : ($hardware->storage_capacity ?? null),
                'gpu' => array_key_exists('gpu', $data) ? $data['gpu'] : ($hardware->gpu ?? null),
                'os' => array_key_exists('os', $data) ? $data['os'] : ($hardware->os ?? null),
                'remarks' => array_key_exists('remarks', $data) ? $data['remarks'] : ($hardware->remarks ?? null),
                'warranty_expiration' => array_key_exists('retirement_date', $data) ? $data['retirement_date'] : ($hardware->warranty_expiration ?? null),
            ], $bitlockerAttributes)
        );

        $newBitlocker = [
            'status' => $updatedHardware->bitlocker_status,
            'drives' => $updatedHardware->getBitlockerDrivesSummary(),
            'reason' => $updatedHardware->bitlocker_reason,
        ];

        if ($oldBitlocker !== $newBitlocker) {
            \App\Models\AssetAuditLog::record(
                'bitlocker_updated',
                __('Updated BitLocker (:status, drives: :drives)', [
                    'status' => $newBitlocker['status'] ?: 'N/A',
                    'drives' => $newBitlocker['drives'] ?: 'N/A',
                ]),
                (int) $record->id,
                $oldBitlocker,
                $newBitlocker
            );
        }

        // Update antivirus software relationships if provided
        if (array_key_exists('antivirus_list', $data)) {
            HardwareSoftware::where('hardware_asset_id', $record->id)->delete();

            if (!empty($data['antivirus_list'])) {
                foreach ((array) $data['antivirus_list'] as $name) {
                    if (!empty($name)) {
                        HardwareSoftware::create([
                            'hardware_asset_id' => $record->id,
                            'software_name' => trim($name),
                        ]);
                    }
                }
            }
        }
    }

    protected function updateSoftwareData($record, array $data): void
    {
        $software = $record->software;
        $record->software()->updateOrCreate(
            ['asset_id' => $record->id],
            [
                'software_type' => array_key_exists('software_type', $data) ? $data['software_type'] : ($software->software_type ?? null),
                'license_type' => array_key_exists('license_type', $data) ? $data['license_type'] : ($software->license_type ?? null),
                'version' => array_key_exists('version', $data) ? $data['version'] : ($software->version ?? null),
                'license_key' => array_key_exists('license_key', $data) ? $data['license_key'] : ($software->license_key ?? null),
            ]
        );

        // Attach software if selected
        if (!empty($data['hardware'])) {
            // Get the hardware records
            $hardwareRecords = Hardware::whereIn('asset_id', $data['hardware'])
                ->pluck('asset_id');

            if ($hardwareRecords->isNotEmpty()) {
                // Get the software record we just created
                $software = Software::where('asset_id', $record->id)->first();

                // Attach hardware to software
                $software->hardware()->attach(
                    $hardwareRecords->mapWithKeys(function ($hardwareAssetId) use ($record) {
                        return [
                            $hardwareAssetId => [
                                'hardware_asset_id' => $hardwareAssetId,
                                'software_asset_id' => $record->id
                            ]
                        ];
                    })->all()
                );
            }
        }
    }

    protected function updatePeripheralsData($record, array $data): void
    {
        $peripherals = $record->peripherals;
        $record->peripherals()->updateOrCreate(
            ['asset_id' => $record->id],
            [
                'peripherals_type' => array_key_exists('peripherals_type', $data) ? $data['peripherals_type'] : ($peripherals->peripherals_type ?? null),
                'IS_Code' => array_key_exists('IS_Code', $data) ? $data['IS_Code'] : ($peripherals->IS_Code ?? null),
                'specifications' => array_key_exists('specifications', $data) ? $data['specifications'] : ($peripherals->specifications ?? null),
                'remarks' => array_key_exists('remarks', $data) ? $data['remarks'] : ($peripherals->remarks ?? null),
                'warranty_expiration' => array_key_exists('retirement_date', $data) ? $data['retirement_date'] : null,
            ]
        );
    }

    protected function createSoftwareBrandModel(string $brandName): int
    {
        // Find or create the brand
        $brand = \App\Models\Brand::firstOrCreate(
            ['name' => $brandName],
            ['name' => $brandName, 'description' => "Software brand: {$brandName}"]
        );

        // Create a model with the same name as the brand for software
        $model = \App\Models\ProductModel::firstOrCreate(
            ['brand_id' => $brand->id, 'name' => $brandName],
            ['brand_id' => $brand->id, 'name' => $brandName, 'description' => $brandName]
        );

        return $model->id;
    }

    public ?string $hardwareCategory = null;

    public function form(Form $form): Form
    {
        switch ($this->record->asset_type) {
            case 'hardware':
                $hardwarePage = new CreateHardwareAsset();
                $hardwarePage->hardwareCategory = $this->hardwareCategory
                    ?? $this->record->hardware?->hardwareType?->category;
                return $hardwarePage->form($form);
            case 'software':
                return (new CreateSoftwareAsset())->form($form);
            default:
                return (new CreatePeripheralsAsset())->form($form);
        }
    }

    protected function getRedirectUrl(): string
    {
        if (request()->query('back_to') === 'assignments') {
            return \App\Filament\Resources\AssignmentResource::getUrl('index');
        }
        return static::getResource()::getUrl('index');
    }
}
