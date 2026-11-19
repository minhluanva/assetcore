@php
$formData = (property_exists($this, 'mountedActionsData') && !empty($this->mountedActionsData))
? current($this->mountedActionsData)
: (property_exists($this, 'data') ? $this->data : []);

$cart = data_get($formData, 'cart', []);

$items = collect();
if (is_array($cart) && !empty($cart)) {
foreach ($cart as $matId => $qty) {
$mat = \App\Models\Material::find($matId);
if (!$mat) continue;

$name = is_array($mat->material_name)
? ($mat->material_name[app()->getLocale()] ?? $mat->material_name['en'] ?? '')
: $mat->material_name;

$divisionName = null;
if ($mat->division) {
$dn = $mat->division->name;
$divisionName = is_array($dn)
? ($dn[app()->getLocale()] ?? $dn['en'] ?? '')
: $dn;
}

$items->push((object)[
'name' => $name,
'code' => $mat->material_code,
'division' => $divisionName,
'unit' => $mat->unit,
'stock' => $mat->current_stock,
'qty' => (int) $qty,
'image' => $mat->image,
]);
}
}
@endphp

<style>
    .sr-summary {
        padding: 4px 0 8px;
    }

    /* Header strip */
    .sr-summary-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 16px;
    }

    .sr-summary-header-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: #EFF6FF;
        border: 1px solid #DBEAFE;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sr-summary-header-icon svg {
        width: 16px;
        height: 16px;
        stroke: #3B82F6;
        fill: none;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .sr-summary-title {
        font-size: 14px;
        font-weight: 600;
        color: #111827;
        margin: 0;
    }

    .sr-summary-sub {
        font-size: 12px;
        color: #9CA3AF;
        margin: 0;
    }

    /* Item list */
    .sr-item-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 16px;
    }

    .sr-item {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 12px 14px;
        transition: border-color .15s;
    }

    .sr-item:hover {
        border-color: #BFDBFE;
    }

    /* Thumbnail */
    .sr-item-thumb {
        width: 48px;
        height: 48px;
        border-radius: 9px;
        background: #F9FAFB;
        border: 1px solid #F3F4F6;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }

    .sr-item-thumb img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 4px;
    }

    .sr-item-thumb-initial {
        font-size: 20px;
        font-weight: 700;
        color: #D1D5DB;
        line-height: 1;
        user-select: none;
    }

    /* Info */
    .sr-item-info {
        flex: 1;
        min-width: 0;
    }

    .sr-item-name {
        font-size: 13px;
        font-weight: 500;
        color: #111827;
        margin: 0 0 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sr-item-meta {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .sr-item-code {
        font-size: 10.5px;
        font-family: ui-monospace, monospace;
        color: #9CA3AF;
    }

    .sr-item-div {
        font-size: 10px;
        font-weight: 500;
        color: #92400E;
        background: #FEF3C7;
        border: 0.5px solid #FCD34D;
        border-radius: 4px;
        padding: 1px 6px;
    }

    /* Quantity chip */
    .sr-item-qty {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 2px;
        flex-shrink: 0;
    }

    .sr-item-qty-val {
        font-size: 20px;
        font-weight: 700;
        color: #1D4ED8;
        line-height: 1;
    }

    .sr-item-qty-unit {
        font-size: 11px;
        color: #93C5FD;
        font-weight: 400;
    }

    /* Divider */
    .sr-divider {
        border: none;
        border-top: 1px solid #F3F4F6;
        margin: 0 0 14px;
    }

    /* Totals row */
    .sr-totals {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #EFF6FF;
        border: 1px solid #DBEAFE;
        border-radius: 10px;
        padding: 11px 16px;
    }

    .sr-totals-label {
        font-size: 13px;
        color: #1E40AF;
        font-weight: 500;
    }

    .sr-totals-val {
        font-size: 13px;
        font-weight: 700;
        color: #1D4ED8;
    }

    /* Empty state */
    .sr-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        padding: 40px 0;
        background: #F9FAFB;
        border: 1px dashed #E5E7EB;
        border-radius: 12px;
    }

    .sr-empty svg {
        width: 28px;
        height: 28px;
        stroke: #D1D5DB;
        fill: none;
        stroke-width: 1.5;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .sr-empty p {
        font-size: 13px;
        color: #9CA3AF;
        margin: 0;
    }
</style>

<div class="sr-summary">

    {{-- Header --}}
    <div class="sr-summary-header">
        <div class="sr-summary-header-icon">
            <svg viewBox="0 0 16 16">
                <path d="M2 2h1.5l2 8h7l1.5-6H5" />
                <circle cx="7" cy="13.5" r="1" />
                <circle cx="12" cy="13.5" r="1" />
            </svg>
        </div>
        <div>
            <p class="sr-summary-title">{{ __('Tóm tắt yêu cầu') }}</p>
            <p class="sr-summary-sub">{{ __('Kiểm tra lại trước khi gửi') }}</p>
        </div>
    </div>

    @if($items->isEmpty())

    <div class="sr-empty">
        <svg viewBox="0 0 24 24">
            <path d="M6 2 3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" />
            <line x1="3" y1="6" x2="21" y2="6" />
            <path d="M16 10a4 4 0 01-8 0" />
        </svg>
        <p>{{ __('Chưa có vật tư nào được chọn.') }}</p>
    </div>

    @else

    <div class="sr-item-list">
        @foreach($items as $item)
        <div class="sr-item">

            {{-- Thumbnail --}}
            <div class="sr-item-thumb">
                @if($item->image)
                <img src="{{ Storage::url($item->image) }}" alt="{{ $item->name }}" loading="lazy" />
                @else
                <span class="sr-item-thumb-initial">{{ mb_substr($item->name, 0, 1) }}</span>
                @endif
            </div>

            {{-- Info --}}
            <div class="sr-item-info">
                <p class="sr-item-name">{{ $item->name }}</p>
                <div class="sr-item-meta">
                    <span class="sr-item-code">{{ $item->code }}</span>
                    @if($item->division)
                    <span class="sr-item-div">{{ $item->division }}</span>
                    @endif
                </div>
            </div>

            {{-- Qty --}}
            <div class="sr-item-qty">
                <span class="sr-item-qty-val">{{ $item->qty }}</span>
                <span class="sr-item-qty-unit">{{ $item->unit }}</span>
            </div>

        </div>
        @endforeach
    </div>

    <hr class="sr-divider" />

    {{-- Totals --}}
    <div class="sr-totals">
        <span class="sr-totals-label">
            {{ __('Tổng cộng') }}: {{ $items->count() }} {{ __('loại vật tư') }}
        </span>
        <span class="sr-totals-val">
            {{ $items->sum('qty') }} {{ __('đơn vị') }}
        </span>
    </div>

    @endif

</div>