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
use Filament\Forms\Form;

class EditAsset extends EditRecord
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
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

        return array_merge($data, [
            'asset_type' => $this->record->asset_type ?? null,
            'asset_status' => $this->record->asset_status ?? null,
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
            'manv' => $this->record->assignments()->whereNull('end_date')->first()?->employee_id,
        ]);
    }

    protected function mutateHardwareData(array $data): array
    {
        $hardware = $this->record->hardware;

        if ($hardware) {
            $data['hardware_type'] = $hardware->hardware_type;
            $data['IS_Code'] = $hardware->IS_Code;
            $data['specifications'] = $hardware->specifications;
            $data['accessories'] = $hardware->accessories;
            $data['mac_address'] = $hardware->mac_address;
            $data['warranty_expiration'] = $this->record->lifecycle?->retirement_date ?? null;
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

            // Update lifecycle data
            $record->lifecycle()->updateOrCreate(
                ['asset_id' => $record->id],
                [
                    'acquisition_date' => $data['acquisition_date'],
                    'retirement_date' => $data['retirement_date'] ?? null,
                ]
            );

            // Update purchase data
            $record->purchases()->updateOrCreate(
                ['asset_id' => $record->id],
                [
                    // 'purchase_order_no' => $data['purchase_order_no'],
                    // 'sales_invoice_no' => $data['sales_invoice_no'],
                    'purchase_order_date' => $data['acquisition_date'],
                    // 'purchase_order_amount' => $data['purchase_order_amount'],
                    'vendor_id' => $data['vendor_id'],
                    'requestor' => $data['requestor'] ?? null,
                ]
            );

            // Create or update assignment if user is selected
            if (!empty($data['manv'])) {
                // Mặc định là Active (1) cho lần gán máy, không đồng bộ theo Asset Status nữa
                $assignmentStatusId = 1;

                // Lấy lần gán hiện tại
                $currentAssignment = \App\Models\Assignment::where('asset_id', $record->id)
                    ->whereNull('end_date')
                    ->orderBy('id', 'desc')
                    ->first();

                if ($currentAssignment && $currentAssignment->employee_id !== $data['manv']) {
                    // Đổi người dùng -> Đóng assignment cũ, tạo mới
                    $currentAssignment->update([
                        'end_date' => now(),
                        'assignment_status' => 2, // Inactive
                    ]);

                    \App\Models\Assignment::create([
                        'asset_id' => $record->id,
                        'employee_id' => $data['manv'],
                        'assignment_status' => $assignmentStatusId,
                        'start_date' => $data['acquisition_date'] ?? now(),
                        'end_date' => null,
                        'remarks' => __('Transferred via Edit Form'),
                    ]);
                } elseif ($currentAssignment && $currentAssignment->employee_id === $data['manv']) {
                    // Vẫn là người cũ -> Cập nhật thông tin
                    $currentAssignment->update([
                        'assignment_status' => $assignmentStatusId,
                        'start_date' => $data['acquisition_date'] ?? $currentAssignment->start_date,
                    ]);
                } else {
                    // Chưa gán cho ai -> Tạo mới
                    \App\Models\Assignment::create([
                        'asset_id' => $record->id,
                        'employee_id' => $data['manv'],
                        'assignment_status' => $assignmentStatusId,
                        'start_date' => $data['acquisition_date'] ?? now(),
                        'end_date' => null,
                    ]);
                }
            } else {
                // Nếu manv TRỐNG -> Kết thúc lần gán hiện tại của tài sản này
                \App\Models\Assignment::where('asset_id', $record->id)
                    ->whereNull('end_date')
                    ->update(['end_date' => now(), 'assignment_status' => 2]); // 2 là Inactive/Returned
            }

            if (! $isManualOverride) {
                AssetStatusResolver::sync($record->fresh());
            }

            return $record;
        });
    }

    protected function updateHardwareData($record, array $data): void
    {
        $hardware = $record->hardware;
        $record->hardware()->updateOrCreate(
            ['asset_id' => $record->id],
            [
                'hardware_type' => $data['hardware_type'] ?? ($hardware->hardware_type ?? null),
                'IS_Code' => $data['IS_Code'] ?? ($hardware->IS_Code ?? null),
                'Asset_Code' => $data['Asset_Code'] ?? ($hardware->Asset_Code ?? null),
                'specifications' => $data['specifications'] ?? ($hardware->specifications ?? null),
                'remarks' => $data['remarks'] ?? ($hardware->remarks ?? null),
                'warranty_expiration' => $data['retirement_date'] ?? ($hardware->warranty_expiration ?? null),
            ]
        );

        // Update software relationships if provided
        if (!empty($data['software'])) {
            $softwareRecords = Software::whereIn('asset_id', $data['software'])->pluck('asset_id');

            if ($softwareRecords->isNotEmpty()) {
                foreach ($softwareRecords as $softwareAssetId) {
                    HardwareSoftware::create([
                        'hardware_asset_id' => $record->id,
                        'software_asset_id' => $softwareAssetId
                    ]);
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
                'software_type' => $data['software_type'] ?? ($software->software_type ?? null),
                'license_type' => $data['license_type'] ?? ($software->license_type ?? null),
                'version' => $data['version'] ?? ($software->version ?? null),
                'license_key' => $data['license_key'] ?? ($software->license_key ?? null),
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
                'peripherals_type' => $data['peripherals_type'] ?? ($peripherals->peripherals_type ?? null),
                'IS_Code' => $data['IS_Code'] ?? ($peripherals->IS_Code ?? null),
                'specifications' => $data['specifications'] ?? ($peripherals->specifications ?? null),
                'remarks' => $data['remarks'] ?? ($peripherals->remarks ?? null),
                'warranty_expiration' => $data['retirement_date'] ?? null,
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

    public function form(Form $form): Form
    {
        switch ($this->record->asset_type) {
            case 'hardware':
                return (new CreateHardwareAsset())->form($form);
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
