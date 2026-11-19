<?php

namespace App\Livewire;

use App\Models\RestockBatch;
use App\Models\RestockOrder;
use App\Models\Vendor;
use App\Notifications\FlexibleNotification;
use App\Services\RestockAdjustmentContext;
use App\Models\RestockOrderAdjustment;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.restock-review')]
class RestockReviewPage extends Component
{
    public string $token;

    public ?RestockBatch $batch = null;

    /** @var array<int, int|string> */
    public array $quantities = [];

    public string $reviewerNotes = '';

    public ?string $flashMessage = null;

    public string $flashType = 'success';

    public bool $expired = false;

    public bool $confirmed = false;

    // Vendor email modal state
    public bool $showConfirmModal = false;

    public string $vendorEmail = '';

    public string $vendorCcEmails = '';

    public string $vendorNotes = '';

    /** @var array<int, array{id: int, name: string, email: string|null}> */
    public array $vendorSuggestions = [];

    // Add item modal state
    public bool $showAddItemModal = false;

    public ?int $selectedMaterialId = null;

    public string $adhocCode = '';

    public string $adhocName = '';

    public string $adhocUnit = '';

    public int $addItemQuantity = 1;

    public ?int $adhocPeripheralTypeId = null;

    public string $newPeripheralTypeName = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->loadBatch();
    }

    public function openAddItemModal(): void
    {
        if (! $this->ensureReviewable()) {
            return;
        }

        $this->resetAddItemForm();
        $this->showAddItemModal = true;
    }

    public function resetAddItemForm(): void
    {
        $this->selectedMaterialId = null;
        $this->adhocCode = \App\Models\Material::generateNextAdHocCode();
        $this->adhocName = '';
        $this->adhocUnit = '';
        $this->addItemQuantity = 1;
        $this->adhocPeripheralTypeId = null;
        $this->newPeripheralTypeName = '';
        $this->resetErrorBag();
    }

    public function updatedSelectedMaterialId($value): void
    {
        if ($value) {
            $mat = \App\Models\Material::find($value);
            if ($mat) {
                $this->adhocCode = $mat->material_code;
                $this->adhocName = $mat->material_name;
                $this->adhocUnit = $mat->unit ?? '';
                $this->adhocPeripheralTypeId = $mat->peripheral_type_id;
            }
        } else {
            $this->adhocCode = \App\Models\Material::generateNextAdHocCode();
            $this->adhocName = '';
            $this->adhocUnit = '';
            $this->adhocPeripheralTypeId = null;
        }
    }

    public function submitAddItem(): void
    {
        if (! $this->ensureReviewable()) {
            return;
        }

        $this->validate([
            'adhocCode' => ['required', 'string', 'max:50'],
            'adhocName' => ['required', 'string', 'max:255'],
            'adhocUnit' => ['nullable', 'string', 'max:50'],
            'addItemQuantity' => ['required', 'integer', 'min:1'],
            'newPeripheralTypeName' => ['nullable', 'string', 'max:255'],
        ]);

        $material = null;

        if ($this->selectedMaterialId) {
            $material = \App\Models\Material::find($this->selectedMaterialId);
        }

        if (! $material) {
            $code = trim($this->adhocCode);
            $material = \App\Models\Material::where('material_code', $code)->first();

            if (! $material) {
                $peripheralTypeId = $this->adhocPeripheralTypeId ?: null;

                if (! empty(trim($this->newPeripheralTypeName))) {
                    $ptName = trim($this->newPeripheralTypeName);
                    $newType = \App\Models\PeripheralType::create([
                        'peripherals_type' => [
                            'vi' => $ptName,
                            'en' => $ptName,
                        ],
                    ]);
                    $peripheralTypeId = $newType->id;
                }

                if (! $peripheralTypeId) {
                    $peripheralTypeId = \App\Models\PeripheralType::where('peripherals_type', 'Khác')->value('id')
                        ?? \App\Models\PeripheralType::first()?->id
                        ?? 1;
                }

                $unit = trim($this->adhocUnit);
                if (empty($unit)) {
                    $unit = 'Cái';
                }

                $material = \App\Models\Material::create([
                    'material_code' => $code,
                    'material_name' => trim($this->adhocName),
                    'unit' => $unit,
                    'peripheral_type_id' => $peripheralTypeId,
                    'current_stock' => 0,
                    'min_stock' => 0,
                ]);
            }
        }

        $existingOrder = $this->batch->orders->firstWhere('material_id', $material->id);

        if ($existingOrder) {
            $newQty = $existingOrder->quantity_ordered + (int) $this->addItemQuantity;
            $existingOrder->update(['quantity_ordered' => $newQty]);
        } else {
            RestockOrder::create([
                'restock_batch_id' => $this->batch->id,
                'material_id' => $material->id,
                'quantity_ordered' => (int) $this->addItemQuantity,
                'status' => RestockOrder::STATUS_PENDING_REVIEW,
                'user_id' => $this->batch->user_id,
            ]);
        }

        $this->showAddItemModal = false;
        $this->batch->refresh()->load(['orders.material', 'user']);
        $this->syncQuantitiesFromBatch();
        $this->setFlash(__('New item added to the restock review list.'), 'success');
    }

    public function openConfirmModal(): void
    {
        if (! $this->ensureReviewable()) {
            return;
        }

        // Pre-fill vendor email from last inbound record of first item
        if (empty($this->vendorEmail) && $this->batch && $this->batch->orders->isNotEmpty()) {
            $firstOrder = $this->batch->orders->first();
            if ($firstOrder && $firstOrder->material_id) {
                $lastInbound = \App\Models\WarehouseInbound::where('material_id', $firstOrder->material_id)
                    ->whereNotNull('vendor_id')
                    ->with('vendor')
                    ->latest('warehouse_date')
                    ->first();
                if ($lastInbound?->vendor?->email) {
                    $this->vendorEmail = $lastInbound->vendor->email;
                }
            }
        }

        $this->showConfirmModal = true;
    }

    public function fillVendorEmail(string $email): void
    {
        $this->vendorEmail = $email;
    }

    public function removeItem(int $orderId): void
    {
        if (! $this->ensureReviewable()) {
            return;
        }

        $order = $this->batch->orders->firstWhere('id', $orderId);

        if ($order) {
            $order->delete();
            $this->batch->refresh()->load(['orders.material', 'user']);
            $this->syncQuantitiesFromBatch();
            $this->setFlash(__('Item removed from list.'), 'info');
        }
    }

    protected function syncQuantitiesFromBatch(): void
    {
        if (! $this->batch) {
            return;
        }

        $this->quantities = $this->batch->orders
            ->mapWithKeys(fn (RestockOrder $order) => [$order->id => $order->quantity_ordered])
            ->all();
    }

    public function saveChanges(): void
    {
        if (! $this->ensureReviewable()) {
            return;
        }

        $this->validate($this->rules());

        RestockAdjustmentContext::using(
            RestockOrderAdjustment::SOURCE_REVIEWER,
            function () {
                DB::transaction(function () {
                    foreach ($this->batch->orders as $order) {
                        $order->update([
                            'quantity_ordered' => (int) $this->quantities[$order->id],
                        ]);
                    }

                    $this->batch->update([
                        'reviewer_notes' => $this->reviewerNotes ?: null,
                    ]);
                });
            },
            $this->batch->recipient_email,
            $this->reviewerNotes ?: null,
        );

        $this->batch->refresh()->load(['orders.material', 'user']);
        $this->syncQuantitiesFromBatch();
        $this->setFlash(__('Changes saved successfully.'), 'success');
    }

    public function confirmOrder(): void
    {
        if (! $this->ensureReviewable()) {
            return;
        }

        $this->validateOnly('vendorEmail', [
            'vendorEmail' => ['nullable', 'email'],
        ]);

        // Parse CC emails (comma/newline separated)
        $ccList = [];
        if (!empty($this->vendorCcEmails)) {
            $ccList = collect(preg_split('/[,\n]+/', $this->vendorCcEmails))
                ->map(fn ($e) => trim($e))
                ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
                ->values()
                ->all();
        }

        $this->saveChanges();

        $service = app(\App\Services\RestockOrderService::class);
        $service->confirmOrderAndSendVendorMail(
            orders: $this->batch->orders,
            overrideVendorEmail: !empty($this->vendorEmail) ? trim($this->vendorEmail) : null,
            ccEmails: $ccList ?: null,
            notes: !empty($this->vendorNotes) ? $this->vendorNotes : ($this->reviewerNotes ?: null),
            senderName: $this->batch->recipient_email
        );

        $this->batch->refresh()->load(['orders.material', 'user']);
        $this->showConfirmModal = false;
        $this->notifySender();
        $this->confirmed = true;
        $this->setFlash(__('Order confirmed and sent to vendor(s). The warehouse team has been notified.'), 'success');
    }

    public function loadBatch(): void
    {
        $this->batch = RestockBatch::where('token', $this->token)
            ->with(['orders.material', 'user'])
            ->first();

        if (! $this->batch) {
            $this->expired = true;
            $this->confirmed = false;

            return;
        }

        if ($this->batch->status === RestockBatch::STATUS_CONFIRMED) {
            $this->confirmed = true;
            $this->expired = true;

            return;
        }

        if (! $this->batch->isReviewable()) {
            $this->expired = true;
            $this->confirmed = false;

            return;
        }

        $this->expired = false;
        $this->confirmed = false;
        $this->syncQuantitiesFromBatch();
        $this->reviewerNotes = $this->batch->reviewer_notes ?? '';
        $this->loadVendorSuggestions();
    }

    public function loadVendorSuggestions(): void
    {
        $this->vendorSuggestions = Vendor::whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'email' => $v->email])
            ->values()
            ->all();
    }

    protected function ensureReviewable(): bool
    {
        $this->batch = RestockBatch::where('token', $this->token)
            ->with(['orders.material', 'user'])
            ->first();

        if (! $this->batch) {
            $this->expired = true;
            $this->setFlash(__('This review link is no longer available.'), 'error');

            return false;
        }

        if ($this->batch->status === RestockBatch::STATUS_CONFIRMED) {
            $this->confirmed = true;
            $this->expired = true;
            $this->setFlash(__('This review link is no longer available.'), 'error');

            return false;
        }

        if (! $this->batch->isReviewable()) {
            $this->expired = true;
            $this->setFlash(__('This review link is no longer available.'), 'error');

            return false;
        }

        $this->expired = false;

        return true;
    }

    protected function rules(): array
    {
        return [
            'quantities' => ['required', 'array'],
            'quantities.*' => ['required', 'integer', 'min:0'],
            'reviewerNotes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function setFlash(string $message, string $type): void
    {
        $this->flashMessage = $message;
        $this->flashType = $type;
    }

    protected function notifySender(): void
    {
        $sender = $this->batch->user;

        if (! $sender) {
            return;
        }

        $adjustedCount = $this->batch->orders
            ->filter(fn (RestockOrder $order) => $order->original_quantity_ordered !== null
                && $order->original_quantity_ordered !== $order->quantity_ordered)
            ->count();

        $message = $adjustedCount > 0
            ? __(':recipient has confirmed the restock request with :count adjusted item(s).', [
                'recipient' => $this->batch->recipient_email,
                'count' => $adjustedCount,
            ])
            : __(':recipient has confirmed the restock request.', [
                'recipient' => $this->batch->recipient_email,
            ]);

        $sender->notify(new FlexibleNotification([
            'title' => __('Restock Request Confirmed'),
            'message' => $message,
            'actionUrl' => url('/admin/inventory-suggestion-page'),
            'actionLabel' => __('View Inventory Suggestions'),
            'type' => 'info',
        ]));
    }

    public function render()
    {
        return view('livewire.restock-review-page', [
            'allMaterials' => \App\Models\Material::orderBy('material_name')->get(['id', 'material_code', 'material_name', 'unit']),
            'allPeripheralTypes' => \App\Models\PeripheralType::all(),
        ]);
    }
}
