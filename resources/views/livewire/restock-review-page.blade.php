<div class="wrap">
    @if (! $batch || ($expired && ! $confirmed))
        <div class="card center-card">
            <div class="icon-circle icon-warning">!</div>
            <h1>{{ __('Link Unavailable') }}</h1>
            <p class="muted">
                @if ($batch && $batch->status === \App\Models\RestockBatch::STATUS_CONFIRMED)
                    {{ __('This restock request has already been confirmed.') }}
                @elseif ($batch && $batch->isExpired())
                    {{ __('This review link has expired. Please contact the warehouse team to resend a new review link.') }}
                @else
                    {{ __('This review link is no longer active or the token is invalid.') }}
                @endif
            </p>
        </div>
    @elseif ($confirmed)
        <div class="card center-card">
            <div class="icon-circle icon-success">✓</div>
            <h1>{{ __('Order Confirmed') }}</h1>
            <p class="muted">{{ __('Thank you. The warehouse team has been notified of your confirmation.') }}</p>

            @if ($batch && $batch->orders->isNotEmpty())
                <div style="margin-top: 20px; text-align: left;">
                    <p style="font-size: .75rem; font-weight: 700; color: #6b7280; text-transform: uppercase;">
                        {{ __('Confirmed items') }}
                    </p>
                    <ul style="padding-left: 18px; margin: 8px 0 0;">
                        @foreach ($batch->orders as $order)
                            <li style="margin-bottom: 4px;">
                                {{ $order->material?->material_name ?? __('Item') }} —
                                <strong>{{ $order->quantity_ordered }} {{ $order->material?->unit }}</strong>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @else
        <div style="margin-bottom: 16px;">
            <h1>{{ __('Review Restock Request') }}</h1>
            <p class="muted">
                {{ __('From') }}: <strong>{{ $batch?->user?->name ?? __('Warehouse Team') }}</strong>
                @if ($batch?->created_at)
                    · {{ $batch->created_at->format('d/m/Y H:i') }}
                @endif
                @if ($batch?->token_expires_at)
                    · {{ __('Expires') }}: {{ $batch->token_expires_at->format('d/m/Y H:i') }}
                @endif
            </p>
        </div>

        @if ($flashMessage)
            <div class="alert alert-{{ $flashType === 'error' ? 'error' : 'success' }}">
                {{ $flashMessage }}
            </div>
        @endif

        @if ($batch?->notes)
            <div class="note-box">
                <strong>{{ __('Notes from warehouse') }}:</strong><br>
                {!! nl2br(e($batch->notes)) !!}
            </div>
        @endif

        <div class="alert alert-info">
            {{ __('Adjust quantities below, click Save to keep your changes, then Confirm when ready to place the order.') }}
        </div>

        <div class="card">
            <div style="padding: 12px 16px; background: #f9fafb; border-bottom: 1px solid #e5e7eb; display: flex; align-items: center; justify-content: space-between;">
                <span style="font-size: .875rem; font-weight: 700; color: #374151;">
                    {{ __('Items List') }} ({{ $batch?->orders?->count() ?? 0 }})
                </span>
                <button type="button" class="btn btn-primary" wire:click="openAddItemModal" style="font-size: .8125rem; padding: 6px 12px;">
                    + {{ __('Add Item') }}
                </button>
            </div>

            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('Material') }}</th>
                            <th>{{ __('In Stock') }}</th>
                            <th>{{ __('Proposed Qty') }}</th>
                            <th>{{ __('Order Qty') }}</th>
                            <th style="width: 48px; text-align: center;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($batch?->orders ?? [] as $order)
                            @php
                                $original = $order->original_quantity_ordered ?? $order->quantity_ordered;
                                $matName = $order->material?->material_name ?? __('Item');
                                $matCode = $order->material?->material_code ?? 'N/A';
                                $stock = $order->material?->current_stock ?? 0;
                                $unit = $order->material?->unit ?? '';
                            @endphp
                            <tr wire:key="order-{{ $order->id }}">
                                <td>
                                    <strong>{{ $matName }}</strong><br>
                                    <span class="muted">{{ $matCode }}</span>
                                </td>
                                <td>{{ $stock }} {{ $unit }}</td>
                                <td>{{ $original }} {{ $unit }}</td>
                                <td>
                                    <input
                                        type="number"
                                        class="qty"
                                        min="0"
                                        wire:model.live.debounce.300ms="quantities.{{ $order->id }}"
                                    >
                                    <span class="muted">{{ $unit }}</span>
                                    @error('quantities.'.$order->id)
                                        <div class="error-text">{{ $message }}</div>
                                    @enderror
                                </td>
                                <td style="text-align: center;">
                                    <button
                                        type="button"
                                        wire:click="removeItem({{ $order->id }})"
                                        wire:confirm="{{ __('Remove this item from the restock request?') }}"
                                        style="background:none; border:none; color:#ef4444; font-size:1.1rem; cursor:pointer; padding:2px 6px; border-radius:4px;"
                                        title="{{ __('Remove Item') }}"
                                    >
                                        ✕
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-body">
                <label for="reviewerNotes" style="display:block; font-weight:600; margin-bottom:6px; font-size:.875rem;">
                    {{ __('Your notes (optional)') }}
                </label>
                <textarea
                    id="reviewerNotes"
                    wire:model.blur="reviewerNotes"
                    placeholder="{{ __('E.g. Supplier out of stock, reduced quantity...') }}"
                ></textarea>
                @error('reviewerNotes')
                    <div class="error-text">{{ $message }}</div>
                @enderror

                <div class="actions">
                    <button type="button" class="btn btn-secondary" wire:click="saveChanges" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="saveChanges">{{ __('Save Changes') }}</span>
                        <span wire:loading wire:target="saveChanges">{{ __('Saving...') }}</span>
                    </button>
                    <button type="button" class="btn btn-success" wire:click="openConfirmModal" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="openConfirmModal">{{ __('Confirm Order') }}</span>
                        <span wire:loading wire:target="openConfirmModal">{{ __('Loading...') }}</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ─── Add Item Modal ─────────────────────────────────────────── --}}
    @if ($showAddItemModal)
        <div class="modal-overlay" wire:click.self="$set('showAddItemModal', false)">
            <div class="modal-box">
                <div class="modal-header">
                    <h2>{{ __('Add Item to Restock Order') }}</h2>
                    <button class="modal-close" wire:click="$set('showAddItemModal', false)" title="{{ __('Close') }}">✕</button>
                </div>

                {{-- Option 1: Select Existing Material --}}
                <div class="field-group">
                    <label for="selectedMaterialId" class="field-label">
                        {{ __('Select Existing Material (Optional)') }}
                        <span class="muted" style="font-weight:400;">— {{ __('auto-fills details') }}</span>
                    </label>
                    <select
                        id="selectedMaterialId"
                        wire:model.live="selectedMaterialId"
                    >
                        <option value="">-- {{ __('Choose existing material or enter new below') }} --</option>
                        @foreach ($allMaterials as $m)
                            <option value="{{ $m->id }}">{{ $m->material_code }} — {{ $m->material_name }} ({{ $m->unit ?? 'cái' }})</option>
                        @endforeach
                    </select>
                </div>

                {{-- Material Code (Editable) --}}
                <div class="field-group">
                    <label for="adhocCode" class="field-label">
                        {{ __('Material Code / Mã vật tư') }} *
                        <span class="muted" style="font-weight:400;">({{ __('auto-suggested, click to edit') }})</span>
                    </label>
                    <input
                        id="adhocCode"
                        type="text"
                        wire:model="adhocCode"
                        placeholder="IS-0001"
                    >
                    @error('adhocCode')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Material Name --}}
                <div class="field-group">
                    <label for="adhocName" class="field-label">{{ __('Item Name / Description') }} *</label>
                    <input
                        id="adhocName"
                        type="text"
                        wire:model="adhocName"
                        placeholder="{{ __('e.g. Printer Toner HP 85A') }}"
                    >
                    @error('adhocName')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Unit & Quantity Grid --}}
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;" class="field-group">
                    <div>
                        <label for="adhocUnit" class="field-label">{{ __('Unit / Đơn vị') }}</label>
                        <input
                            id="adhocUnit"
                            type="text"
                            wire:model="adhocUnit"
                            placeholder="{{ __('Pcs, Box...') }}"
                        >
                    </div>
                    <div>
                        <label for="addItemQuantity" class="field-label">{{ __('Quantity') }} *</label>
                        <input
                            id="addItemQuantity"
                            type="number"
                            min="1"
                            wire:model="addItemQuantity"
                        >
                        @error('addItemQuantity')
                            <div class="error-text">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Category Select --}}
                <div class="field-group">
                    <label for="adhocPeripheralTypeId" class="field-label">{{ __('Peripheral Type / Category') }}</label>
                    <select id="adhocPeripheralTypeId" wire:model="adhocPeripheralTypeId">
                        <option value="">-- {{ __('Select Existing Category') }} --</option>
                        @foreach ($allPeripheralTypes as $pt)
                            <option value="{{ $pt->id }}">{{ $pt->peripherals_type }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Add New Category --}}
                <div class="field-group">
                    <label for="newPeripheralTypeName" class="field-label" style="color:#2563eb;">
                        + {{ __('Or Add New Category (if not in list)') }}
                    </label>
                    <input
                        id="newPeripheralTypeName"
                        type="text"
                        wire:model="newPeripheralTypeName"
                        placeholder="{{ __('Type new category name...') }}"
                    >
                </div>

                <div class="actions" style="margin-top:20px;">
                    <button type="button" class="btn btn-secondary" wire:click="$set('showAddItemModal', false)">
                        {{ __('Cancel') }}
                    </button>
                    <button type="button" class="btn btn-primary" wire:click="submitAddItem" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="submitAddItem">+ {{ __('Add to Restock List') }}</span>
                        <span wire:loading wire:target="submitAddItem">{{ __('Adding...') }}</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ─── Vendor Email Confirm Modal ────────────────────────────────── --}}
    @if ($showConfirmModal)
        <div class="modal-overlay" wire:click.self="$set('showConfirmModal', false)">
            <div class="modal-box">
                <div class="modal-header">
                    <h2>{{ __('Confirm Order & Notify Vendor') }}</h2>
                    <button class="modal-close" wire:click="$set('showConfirmModal', false)" title="{{ __('Close') }}">✕</button>
                </div>

                {{-- Items readonly summary --}}
                <div style="margin-bottom: 16px;">
                    <p class="field-label">{{ __('Order Summary (read-only)') }}</p>
                    <div class="summary-table-wrap">
                        <table style="font-size:.85rem;">
                            <thead>
                                <tr>
                                    <th>{{ __('Item') }}</th>
                                    <th style="text-align:right;">{{ __('Qty') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($batch->orders as $order)
                                    <tr>
                                        <td>
                                            {{ $order->material->material_name }}
                                            <span class="muted" style="font-size:.75rem;">({{ $order->material->material_code }})</span>
                                        </td>
                                        <td style="text-align:right;font-weight:700;">{{ $quantities[$order->id] ?? $order->quantity_ordered }} {{ $order->material->unit }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Vendor suggestions --}}
                @if (!empty($vendorSuggestions))
                    <div style="margin-bottom: 12px;">
                        <p class="field-label">{{ __('Quick-fill from vendor list') }}</p>
                        <div style="display:flex; flex-wrap:wrap; gap:6px;">
                            @foreach ($vendorSuggestions as $v)
                                <button
                                    type="button"
                                    class="vendor-chip {{ $vendorEmail === $v['email'] ? 'vendor-chip-active' : '' }}"
                                    wire:click="fillVendorEmail('{{ $v['email'] }}')"
                                >
                                    {{ $v['name'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Vendor email input --}}
                <div class="field-group">
                    <label for="vendorEmail" class="field-label">
                        {{ __('Vendor Email') }}
                        <span class="muted" style="font-weight:400;">({{ __('leave blank to auto-detect by item history') }})</span>
                    </label>
                    <input
                        id="vendorEmail"
                        type="email"
                        wire:model.blur="vendorEmail"
                        placeholder="vendor@example.com"
                    >
                    @error('vendorEmail')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                {{-- CC emails --}}
                <div class="field-group">
                    <label for="vendorCcEmails" class="field-label">
                        {{ __('CC Emails') }}
                        <span class="muted" style="font-weight:400;">({{ __('comma-separated, optional') }})</span>
                    </label>
                    <input
                        id="vendorCcEmails"
                        type="text"
                        wire:model.blur="vendorCcEmails"
                        placeholder="manager@example.com, another@example.com"
                    >
                </div>

                {{-- Vendor notes --}}
                <div class="field-group">
                    <label for="vendorNotes" class="field-label">{{ __('Notes for Vendor (optional)') }}</label>
                    <textarea
                        id="vendorNotes"
                        wire:model.blur="vendorNotes"
                        placeholder="{{ __('E.g. Urgent delivery required, preferred packaging...') }}"
                        style="min-height:72px;"
                    ></textarea>
                </div>

                <div class="actions">
                    <button type="button" class="btn btn-secondary" wire:click="$set('showConfirmModal', false)">
                        {{ __('Cancel') }}
                    </button>
                    <button type="button" class="btn btn-success" wire:click="confirmOrder" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="confirmOrder">✓ {{ __('Confirm & Send') }}</span>
                        <span wire:loading wire:target="confirmOrder">{{ __('Sending...') }}</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
