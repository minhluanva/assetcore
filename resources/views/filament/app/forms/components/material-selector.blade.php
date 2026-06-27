@php
    $formData = (property_exists($this, 'mountedActionsData') && !empty($this->mountedActionsData))
        ? current($this->mountedActionsData)
        : (property_exists($this, 'data') ? $this->data : []);

    $typeId = data_get($formData, 'peripheral_type_id');
    $materials = $typeId
        ? \App\Models\Material::with('divisions')->where('peripheral_type_id', $typeId)->get()
        : collect();

    $statePath = $getStatePath();
@endphp

{{-- =====================================================================
Material Picker — Redesigned UI
===================================================================== --}}

<style>
    /* ---------- Reset / Base ---------- */
    .mp-wrap *,
    .mp-wrap *::before,
    .mp-wrap *::after {
        box-sizing: border-box;
    }

    /* ---------- Grid ---------- */
    .mp-wrap {
        padding: 4px 0 16px;
    }

    .mp-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
    }

    .mp-header-label {
        font-size: 13px;
        color: #6B7280;
        font-weight: 400;
    }

    .mp-sel-info {
        font-size: 12px;
        color: #9CA3AF;
        transition: opacity .2s;
    }

    .mp-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: 12px;
    }
    
    @media (min-width: 768px) {
        .mp-grid {
            grid-template-columns: repeat(auto-fill, minmax(165px, 1fr));
        }
    }

    /* ---------- Card ---------- */
    .mp-card {
        position: relative;
        display: flex;
        flex-direction: column;
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 14px;
        overflow: hidden;
        transition: border-color .15s ease, box-shadow .15s ease;
        cursor: pointer;
    }

    .mp-card:not(.mp-card--oos):hover {
        border-color: #93C5FD;
        box-shadow: 0 2px 10px rgba(59, 130, 246, .08);
    }

    .mp-card--selected {
        border: 1.5px solid #3B82F6 !important;
        background: #EFF6FF;
    }

    .mp-card--oos {
        opacity: .55;
        cursor: not-allowed;
    }

    /* ---------- Thumbnail ---------- */
    .mp-thumb {
        height: 112px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #F9FAFB;
        border-bottom: 1px solid #F3F4F6;
        position: relative;
        overflow: visible;
        flex-shrink: 0;
        transition: background .15s;
        z-index: 1;
    }

    .mp-card--selected .mp-thumb {
        background: #DBEAFE;
    }

    .mp-card:not(.mp-card--oos):not(.mp-card--selected):hover .mp-thumb {
        background: #EFF6FF;
    }

    .mp-thumb img {
        width: 100%;
        height: 112px;
        object-fit: contain;
        padding: 10px;
        transition: transform .2s ease;
        border-radius: 4px;
    }

    .mp-card:not(.mp-card--oos):hover .mp-thumb>img {
        transform: scale(1.04);
    }

    /* ---------- Zoom Popup ---------- */
    .mp-thumb:hover .mp-zoom-popup {
        opacity: 1;
        transform: translateX(-50%) scale(1);
        visibility: visible;
    }

    .mp-zoom-popup {
        position: absolute;
        left: 50%;
        bottom: calc(100% + 15px);
        transform: translateX(-50%) scale(0.8);
        width: 450px;
        height: 450px;
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, .25), 0 5px 15px rgba(0, 0, 0, .1);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 15px;
        z-index: 9999;
        pointer-events: none;
        opacity: 0;
        visibility: hidden;
        transition: all .25s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid #E5E7EB;
    }

    @media (max-width: 768px) {
        .mp-thumb:hover .mp-zoom-popup {
            display: none !important;
        }
    }

    .mp-zoom-popup img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        border-radius: 12px;
        padding: 0;
    }

    .mp-thumb-initial {
        font-size: 36px;
        font-weight: 700;
        color: #D1D5DB;
        line-height: 1;
        user-select: none;
        transition: color .15s;
    }

    .mp-card--selected .mp-thumb-initial {
        color: #93C5FD;
    }

    .mp-card:not(.mp-card--oos):not(.mp-card--selected):hover .mp-thumb-initial {
        color: #BFDBFE;
    }

    /* Check badge */
    .mp-check {
        position: absolute;
        top: 8px;
        right: 8px;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: #3B82F6;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 1px 4px rgba(59, 130, 246, .35);
    }

    .mp-check svg {
        width: 11px;
        height: 11px;
        stroke: #fff;
        fill: none;
        stroke-width: 2.5;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    /* ---------- Body ---------- */
    .mp-body {
        padding: 11px 13px 13px;
        display: flex;
        flex-direction: column;
        flex: 1;
        gap: 0;
    }

    .mp-name {
        font-size: 13px;
        font-weight: 500;
        color: #111827;
        line-height: 1.35;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        margin: 0 0 3px;
    }

    .mp-card--selected .mp-name {
        color: #1D4ED8;
    }

    .mp-code {
        font-size: 10.5px;
        font-family: ui-monospace, SFMono-Regular, monospace;
        color: #9CA3AF;
        margin: 0 0 8px;
    }

    /* Division badge */
    .mp-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 10.5px;
        font-weight: 600;
        color: #92400E;
        background: #FFFBEB;
        border: 1px solid #FDE68A;
        border-radius: 6px;
        padding: 3px 8px;
        margin-bottom: 12px;
        width: fit-content;
        max-width: 100%;
        line-height: 1.4;
    }

    .mp-badge svg {
        width: 12px;
        height: 12px;
        flex-shrink: 0;
        stroke: #D97706;
        fill: none;
        stroke-width: 2;
    }

    /* ---------- Stock row ---------- */
    .mp-divider {
        border: none;
        border-top: 1px solid #F3F4F6;
        margin: 0 0 9px;
    }

    .mp-stock-row {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: #6B7280;
        margin-bottom: 9px;
    }

    .mp-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .mp-dot--in {
        background: #10B981;
    }

    .mp-dot--out {
        background: #F87171;
    }

    .mp-stock-count {
        font-weight: 600;
        color: #374151;
    }

    .mp-stock-unit {
        font-size: 10.5px;
        color: #9CA3AF;
        font-style: normal;
    }

    .mp-stock-oos {
        color: #EF4444;
        font-size: 12px;
    }

    /* ---------- Actions ---------- */
    .mp-actions {
        margin-top: auto;
    }

    /* Nút chọn */
    .mp-btn-select {
        width: 100%;
        height: 34px;
        border: 1px solid #E5E7EB;
        border-radius: 8px;
        background: transparent;
        color: #6B7280;
        font-size: 12px;
        font-weight: 500;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        transition: background .12s, border-color .12s, color .12s;
    }

    .mp-btn-select:hover {
        background: #EFF6FF;
        border-color: #93C5FD;
        color: #2563EB;
    }

    .mp-btn-select svg {
        width: 13px;
        height: 13px;
        stroke: currentColor;
        fill: none;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    /* Quantity control */
    .mp-qty {
        height: 34px;
        border: 1.5px solid #3B82F6;
        border-radius: 8px;
        display: flex;
        align-items: center;
        overflow: hidden;
        background: #fff;
    }

    .mp-qty-btn {
        width: 34px;
        height: 100%;
        border: none;
        background: transparent;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #3B82F6;
        flex-shrink: 0;
        transition: background .1s;
    }

    .mp-qty-btn:hover:not([disabled]) {
        background: #DBEAFE;
    }

    .mp-qty-btn[disabled],
    .mp-qty-btn.mp-qty-btn--max {
        opacity: .3;
        cursor: not-allowed;
    }

    .mp-qty-btn svg {
        width: 12px;
        height: 12px;
        stroke: currentColor;
        fill: none;
        stroke-width: 2.2;
        stroke-linecap: round;
    }

    .mp-qty-val {
        flex: 1;
        text-align: center;
        font-size: 14px;
        font-weight: 600;
        color: #111827;
        line-height: 1;
    }

    /* OOS placeholder button */
    .mp-oos-slot {
        height: 34px;
        border: 1px dashed #E5E7EB;
        border-radius: 8px;
        background: #F9FAFB;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .mp-oos-slot span {
        font-size: 11px;
        color: #D1D5DB;
    }

    /* ---------- Empty state ---------- */
    .mp-empty {
        grid-column: 1 / -1;
        padding: 48px 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        background: #F9FAFB;
        border: 1px dashed #E5E7EB;
        border-radius: 14px;
    }

    .mp-empty-icon {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: #fff;
        border: 1px solid #F3F4F6;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 4px;
    }

    .mp-empty-icon svg {
        width: 22px;
        height: 22px;
        stroke: #D1D5DB;
        fill: none;
        stroke-width: 1.5;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .mp-empty h3 {
        font-size: 14px;
        font-weight: 600;
        color: #374151;
        margin: 0;
    }

    .mp-empty p {
        font-size: 13px;
        color: #9CA3AF;
        margin: 0;
    }
</style>

<div class="mp-wrap" x-data="{
        cart: @entangle($statePath),
        getQty(id) {
            return this.cart && this.cart[id] !== undefined ? parseInt(this.cart[id]) : 0;
        },
        setQty(id, val) {
            if (!this.cart || Array.isArray(this.cart)) this.cart = {};
            if (val > 0) {
                this.cart[id] = val;
            } else {
                delete this.cart[id];
            }
            this.cart = { ...this.cart };
        },
        getTotalItems() {
            if (!this.cart) return 0;
            return Object.keys(this.cart).length;
        }
    }">

    {{-- Header --}}
    <div class="mp-header">
        <span class="mp-header-label">{{ __('Chọn vật tư cần xuất') }}</span>
        <span class="mp-sel-info" x-show="getTotalItems() > 0" x-transition>
            <span class="text-primary-600 font-bold bg-primary-50 px-2 py-1 rounded-md text-xs">
                Giỏ hàng: <span x-text="getTotalItems()"></span> loại
            </span>
        </span>
    </div>

    {{-- Grid --}}
    <div class="mp-grid">

        @forelse($materials as $material)
            @php
                $nameEn = is_array($material->material_name) ? ($material->material_name['en'] ?? '') : $material->material_name;
                $nameVi = is_array($material->material_name) ? ($material->material_name['vi'] ?? '') : $material->material_name;
                $displayName = app()->getLocale() === 'vi' ? ($nameVi ?: $nameEn) : ($nameEn ?: $nameVi);

                $divisionNames = $material->divisions->map(function ($div) {
                    $dn = $div->name;
                    return is_array($dn)
                        ? ($dn[app()->getLocale()] ?? $dn['en'] ?? '')
                        : $dn;
                })->filter()->implode(', ');

                $stock = $material->current_stock;
                $unit = $material->unit;
                $initial = mb_substr($displayName, 0, 1);
                $isOos = $stock <= 0;
            @endphp

            <div class="mp-card{{ $isOos ? ' mp-card--oos' : '' }}"
                :class="{ 'mp-card--selected': getQty({{ $material->id }}) > 0 }">
                {{-- Thumbnail --}}
                <div class="mp-thumb">

                    @if($material->image)
                        <img src="{{ Storage::url($material->image) }}" alt="{{ $displayName }}" loading="lazy" />
                        {{-- Zoom popup --}}
                        <div class="mp-zoom-popup">
                            <img src="{{ Storage::url($material->image) }}" alt="{{ $displayName }}" />
                        </div>
                    @else
                        <span class="mp-thumb-initial">{{ $initial }}</span>
                    @endif

                    {{-- Check badge --}}
                    <div class="mp-check" x-show="getQty({{ $material->id }}) > 0" x-transition style="display: none;">
                        <svg viewBox="0 0 12 10">
                            <polyline points="1,5.5 4.5,9 11,1" />
                        </svg>
                    </div>

                </div>

                {{-- Body --}}
                <div class="mp-body">

                    <p class="mp-name">{{ $displayName }}</p>
                    <p class="mp-code">{{ $material->material_code }}</p>

                    {{-- Division badges --}}
                    @if($divisionNames)
                        <div class="mp-badge" title="{{ $divisionNames }}">
                            <svg viewBox="0 0 24 24">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            {{ $divisionNames }}
                        </div>
                    @endif

                    <hr class="mp-divider" />

                    {{-- Stock status --}}
                    <div class="mp-stock-row">
                        @if($isOos)
                            <span class="mp-dot mp-dot--out"></span>
                            <span class="mp-stock-oos">{{ __('Hết hàng') }}</span>
                        @else
                            <span class="mp-dot mp-dot--in"></span>
                            <span>
                                {{ __('Có sẵn') }}:
                                <span class="mp-stock-count">{{ $stock }}</span>
                                <em class="mp-stock-unit">{{ $unit }}</em>
                            </span>
                        @endif
                    </div>

                    {{-- Actions --}}
                    <div class="mp-actions">

                        @if($isOos)

                            <div class="mp-oos-slot">
                                <span>{{ __('Vui lòng chọn mục khác') }}</span>
                            </div>

                        @else

                            {{-- Nút chọn --}}
                            <button type="button" class="mp-btn-select" x-show="getQty({{ $material->id }}) === 0"
                                x-on:click="setQty({{ $material->id }}, 1)">
                                <svg viewBox="0 0 14 14">
                                    <line x1="7" y1="1" x2="7" y2="13" />
                                    <line x1="1" y1="7" x2="13" y2="7" />
                                </svg>
                                {{ __('Chọn vật tư') }}
                            </button>

                            {{-- Bộ điều chỉnh số lượng --}}
                            <div class="mp-qty" x-show="getQty({{ $material->id }}) > 0" style="display: none;">
                                {{-- Giảm / Huỷ chọn --}}
                                <button type="button" class="mp-qty-btn"
                                    x-on:click.prevent="setQty({{ $material->id }}, getQty({{ $material->id }}) - 1)">
                                    <svg viewBox="0 0 12 2">
                                        <line x1="1" y1="1" x2="11" y2="1" />
                                    </svg>
                                </button>

                                {{-- Giá trị --}}
                                <span class="mp-qty-val" x-text="getQty({{ $material->id }})"></span>

                                {{-- Tăng --}}
                                <button type="button" class="mp-qty-btn"
                                    :class="{ 'mp-qty-btn--max': getQty({{ $material->id }}) >= {{ $stock }} }"
                                    x-on:click.prevent="getQty({{ $material->id }}) < {{ $stock }} ? setQty({{ $material->id }}, getQty({{ $material->id }}) + 1) : null">
                                    <svg viewBox="0 0 12 12">
                                        <line x1="6" y1="1" x2="6" y2="11" />
                                        <line x1="1" y1="6" x2="11" y2="6" />
                                    </svg>
                                </button>
                            </div>

                        @endif

                    </div>
                </div>
            </div>

        @empty

            <div class="mp-empty">
                <div class="mp-empty-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M20 7H4a1 1 0 00-1 1v11a1 1 0 001 1h16a1 1 0 001-1V8a1 1 0 00-1-1z" />
                        <path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2" />
                        <line x1="12" y1="12" x2="12" y2="16" />
                        <line x1="10" y1="14" x2="14" y2="14" />
                    </svg>
                </div>
                <h3>{{ __('Trống') }}</h3>
                <p>{{ __('Không có vật tư nào trong danh mục này.') }}</p>
            </div>

        @endforelse

    </div>
</div>