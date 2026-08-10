<x-filament-panels::page>

@php
    $palette = [
        ['fill' => '#E6F1FB', 'bd' => '#185FA5', 'tx' => '#0C447C'],
        ['fill' => '#EEEDFE', 'bd' => '#534AB7', 'tx' => '#3C3489'],
        ['fill' => '#FAEEDA', 'bd' => '#854F0B', 'tx' => '#633806'],
        ['fill' => '#E1F5EE', 'bd' => '#0F6E56', 'tx' => '#085041'],
        ['fill' => '#FBEAF0', 'bd' => '#993556', 'tx' => '#72243E'],
        ['fill' => '#EAF3DE', 'bd' => '#3B6D11', 'tx' => '#27500A'],
        ['fill' => '#FCEBEB', 'bd' => '#A32D2D', 'tx' => '#791F1F'],
    ];

    $defaultStyle = ['fill' => '#F1EFE8', 'bd' => '#5F5E5A', 'tx' => '#444441'];

    $colorMap = [];
    foreach ($deviceTypes as $index => $dt) {
        $colorMap[$dt->name] = $palette[$index % count($palette)];
    }

    function getStyle($device, $colorMap, $defaultStyle) {
        if (!$device->deviceType) return $defaultStyle;
        return $colorMap[$device->deviceType->name] ?? $defaultStyle;
    }
@endphp

{{-- ===================== STYLES ===================== --}}
<style>
    .rp * { box-sizing: border-box; }

    /* ---------- Location Tabs ---------- */
    .rp-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px; align-items: center; }

    .rp-tab {
        padding: 6px 14px; border-radius: 999px; font-size: 12px; font-weight: 500;
        border: 0.5px solid rgb(var(--gray-200)); background: transparent;
        color: rgb(var(--gray-500)); cursor: pointer; transition: all .15s;
    }
    .rp-tab:hover { background: rgb(var(--gray-100)); color: rgb(var(--gray-900)); }
    .rp-tab.active { background: rgb(var(--gray-900)); color: #fff; border-color: transparent; }
    .dark .rp-tab.active { background: #fff; color: rgb(var(--gray-900)); }

    .rp-tab-add {
        display: flex; align-items: center; gap: 4px; padding: 5px 12px;
        border-radius: 999px; font-size: 12px;
        border: 0.5px dashed rgb(var(--gray-300)); background: transparent;
        color: rgb(var(--gray-400)); cursor: pointer; transition: all .15s;
    }
    .rp-tab-add:hover {
        border-color: rgb(var(--gray-500)); color: rgb(var(--gray-700));
        background: rgb(var(--gray-50));
    }
    .dark .rp-tab-add:hover { color: rgb(var(--gray-200)); background: rgb(var(--gray-800)); }

    /* Inline add-location form */
    .rp-loc-form { display: flex; gap: 6px; align-items: center; }
    .rp-loc-form input {
        font-size: 12px; padding: 5px 10px; border-radius: 999px;
        border: 0.5px solid rgb(var(--gray-300)); background: #fff;
        color: rgb(var(--gray-900)); width: 150px;
    }
    .dark .rp-loc-form input {
        background: rgb(var(--gray-800)); border-color: rgb(var(--gray-600));
        color: rgb(var(--gray-100));
    }
    .rp-loc-form input:focus { outline: none; border-color: rgb(var(--gray-500)); }
    .rp-loc-btn-ok {
        padding: 5px 12px; font-size: 12px; border-radius: 999px;
        border: 0.5px solid rgb(var(--gray-900));
        background: rgb(var(--gray-900)); color: #fff; cursor: pointer;
    }
    .dark .rp-loc-btn-ok { background: #fff; color: rgb(var(--gray-900)); border-color: #fff; }
    .rp-loc-btn-cancel {
        padding: 5px 8px; font-size: 12px; border-radius: 999px;
        border: 0.5px solid rgb(var(--gray-200)); background: transparent;
        color: rgb(var(--gray-500)); cursor: pointer;
    }

    /* ---------- Legend ---------- */
    .rp-legend { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
    .rp-leg-item { display: flex; align-items: center; gap: 5px; font-size: 11px; color: rgb(var(--gray-500)); }
    .rp-leg-dot { width: 7px; height: 7px; border-radius: 2px; flex-shrink: 0; }

    /* ---------- Toolbar & Responsive Modes ---------- */
    .rp-toolbar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 10px; margin-bottom: 16px; background: rgb(var(--gray-50));
        padding: 8px 12px; border-radius: 10px; border: 0.5px solid rgb(var(--gray-200));
    }
    .dark .rp-toolbar { background: rgb(var(--gray-800)); border-color: rgb(var(--gray-700)); }

    .rp-view-toggle { display: flex; gap: 4px; background: rgb(var(--gray-200)); padding: 2px; border-radius: 6px; }
    .dark .rp-view-toggle { background: rgb(var(--gray-700)); }
    .rp-view-btn {
        padding: 4px 10px; font-size: 11px; font-weight: 500; border-radius: 4px;
        border: none; background: transparent; color: rgb(var(--gray-600)); cursor: pointer;
        transition: all .15s; display: flex; align-items: center; gap: 4px;
    }
    .dark .rp-view-btn { color: rgb(var(--gray-400)); }
    .rp-view-btn.active { background: #fff; color: rgb(var(--gray-900)); box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
    .dark .rp-view-btn.active { background: rgb(var(--gray-900)); color: #fff; }

    .rp-search-box {
        position: relative; display: flex; align-items: center;
    }
    .rp-search-box input {
        font-size: 12px; padding: 5px 10px 5px 28px; border-radius: 6px;
        border: 0.5px solid rgb(var(--gray-300)); background: #fff;
        color: rgb(var(--gray-900)); width: 180px;
    }
    .dark .rp-search-box input { background: rgb(var(--gray-900)); border-color: rgb(var(--gray-600)); color: rgb(var(--gray-100)); }
    .rp-search-icon { position: absolute; left: 8px; font-size: 11px; color: rgb(var(--gray-400)); pointer-events: none; }

    .rp-nav-group { display: flex; gap: 4px; align-items: center; }
    .rp-scroll-btn {
        padding: 4px 8px; border-radius: 6px; border: 0.5px solid rgb(var(--gray-300));
        background: #fff; color: rgb(var(--gray-700)); display: flex; align-items: center; justify-content: center;
        cursor: pointer; font-size: 11px; font-weight: 500; gap: 3px; transition: all .15s;
    }
    .rp-scroll-btn:hover { background: rgb(var(--gray-100)); border-color: rgb(var(--gray-400)); }
    .dark .rp-scroll-btn { background: rgb(var(--gray-800)); border-color: rgb(var(--gray-600)); color: rgb(var(--gray-200)); }
    .dark .rp-scroll-btn:hover { background: rgb(var(--gray-700)); }

    /* ---------- Rack Row Container ---------- */
    .rp-rack-row {
        display: flex; gap: 16px; overflow-x: auto;
        padding: 12px 36px 24px 12px; align-items: flex-start;
        scroll-behavior: smooth; cursor: grab;
    }
    .rp-rack-row.is-panning { cursor: grabbing !important; user-select: none; }
    .rp-rack-row::-webkit-scrollbar { height: 6px; }
    .rp-rack-row::-webkit-scrollbar-thumb { background: rgb(var(--gray-300)); border-radius: 3px; }
    .dark .rp-rack-row::-webkit-scrollbar-thumb { background: rgb(var(--gray-700)); }

    .rp-rack-row.grid-mode {
        flex-wrap: wrap !important;
        overflow-x: visible !important;
        padding-right: 12px !important;
    }

    /* ---------- Rack card ---------- */
    .rp-rack {
        flex-shrink: 0; width: 288px; position: relative;
        border: 0.5px solid rgb(var(--gray-200)); border-radius: 12px;
        background: #fff; transition: transform .15s, box-shadow .15s;
    }
    .dark .rp-rack { border-color: rgb(var(--gray-700)); background: rgb(var(--gray-900)); }
    .rp-rack.panel-open { overflow: visible; }
    .rp-rack:not(.panel-open) { overflow: hidden; }
    .rp-rack:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.06); }

    /* Header */
    .rp-rack-hd {
        padding: 9px 10px 9px 12px;
        border-bottom: 0.5px solid rgb(var(--gray-200));
        background: rgb(var(--gray-50));
        display: flex; align-items: center; justify-content: space-between; gap: 6px;
        border-radius: 12px 12px 0 0;
    }
    .dark .rp-rack-hd { border-color: rgb(var(--gray-700)); background: rgb(var(--gray-800)); }

    .rp-rack-hd-left { display: flex; flex-direction: column; gap: 2px; align-items: flex-start; min-width: 0; flex: 1; }
    .rp-rack-name {
        font-size: 13px; font-weight: 600; color: rgb(var(--gray-900));
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .dark .rp-rack-name { color: rgb(var(--gray-100)); }

    .rp-rack-idx {
        font-size: 9px; font-weight: 700; color: rgb(var(--gray-500));
        background: rgb(var(--gray-200)); padding: 1px 5px; border-radius: 4px;
    }
    .dark .rp-rack-idx { background: rgb(var(--gray-700)); color: rgb(var(--gray-300)); }

    .rp-hd-add-btn {
        display: flex; align-items: center; justify-content: center;
        width: 20px; height: 20px; border-radius: 5px;
        border: 0.5px solid rgb(var(--gray-300)); background: transparent;
        color: rgb(var(--gray-400)); cursor: pointer; flex-shrink: 0;
        transition: all .15s; padding: 0; line-height: 1;
    }
    .rp-hd-add-btn:hover {
        background: #fff; color: rgb(var(--gray-900)); border-color: rgb(var(--gray-500));
    }
    .dark .rp-hd-add-btn:hover { background: rgb(var(--gray-700)); color: rgb(var(--gray-100)); }

    /* Usage bar */
    .rp-rack-hd-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    .rp-bar-wrap { width: 40px; height: 4px; background: rgb(var(--gray-200)); border-radius: 2px; overflow: hidden; }
    .dark .rp-bar-wrap { background: rgb(var(--gray-700)); }
    .rp-bar-fill { height: 100%; border-radius: 2px; }
    .rp-u-text { font-size: 10px; color: rgb(var(--gray-400)); white-space: nowrap; }

    /* ---------- Rack Body (Compact 320px Height) ---------- */
    .rp-rack-body {
        padding: 8px;
        max-height: 320px;
        overflow-y: auto;
        scroll-behavior: smooth;
    }
    .rp-rack-body::-webkit-scrollbar { width: 4px; }
    .rp-rack-body::-webkit-scrollbar-thumb { background: rgb(var(--gray-300)); border-radius: 4px; }
    .dark .rp-rack-body::-webkit-scrollbar-thumb { background: rgb(var(--gray-700)); }

    .rp-u-row {
        display: flex; align-items: stretch; min-height: 26px;
        border-bottom: 0.5px solid rgb(var(--gray-100));
    }
    .dark .rp-u-row { border-color: rgb(var(--gray-800)); }
    .rp-u-row:last-child { border-bottom: none; }

    .rp-u-num {
        font-size: 9px; color: rgb(var(--gray-400)); width: 16px;
        padding-right: 3px; display: flex; align-items: center;
        justify-content: flex-end; flex-shrink: 0;
    }
    .rp-u-slot { flex: 1; display: flex; align-items: stretch; padding: 1px 0; }
    .rp-u-slot-empty {
        cursor: pointer; border: 0.5px dashed transparent;
        transition: all .15s ease-in-out; display: flex;
        align-items: center; justify-content: center; border-radius: 4px;
    }
    .rp-u-slot-empty:hover {
        background: rgba(59, 130, 246, 0.08); border-color: rgba(59, 130, 246, 0.4);
    }
    .rp-dev-block[draggable="true"], .rp-unc[draggable="true"] { cursor: grab; }
    .rp-dev-block:active, .rp-unc:active { cursor: grabbing; }

    .rp-u-slot-empty.rp-drag-over {
        background: rgba(34, 197, 94, 0.25) !important;
        border: 1.5px dashed #22c55e !important;
    }
    .rp-unracked-zone.rp-drag-over {
        background: rgba(239, 68, 68, 0.12) !important;
        border: 1.5px dashed #ef4444 !important;
    }
    .rp-rack-drag-over {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.35) !important;
        background: rgba(59, 130, 246, 0.1) !important;
    }
    .rp-is-dragging .rp-u-slot-empty {
        background: rgba(59, 130, 246, 0.12) !important;
        border: 1.5px dashed rgba(59, 130, 246, 0.6) !important;
    }
    .rp-is-dragging .rp-u-slot-empty .rp-empty-hint {
        opacity: 1 !important; color: #2563eb !important; font-weight: 700;
    }
    .rp-empty-hint {
        font-size: 9px; color: rgba(59, 130, 246, 0.85);
        font-weight: 600; opacity: 0; transition: opacity .15s ease-in-out;
    }
    .rp-u-slot-empty:hover .rp-empty-hint { opacity: 1; }

    .rp-dev-block {
        flex: 1; padding: 3px 7px; cursor: pointer;
        border-left: 3px solid; border-radius: 0;
        display: flex; flex-direction: column; justify-content: center;
        transition: opacity .12s; overflow: hidden;
    }
    .rp-dev-block:hover { opacity: .78; }

    .rp-dev-name {
        font-size: 11px; font-weight: 500; color: rgb(var(--gray-900));
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .dark .rp-dev-name { color: rgb(var(--gray-100)); }
    .rp-dev-type { font-size: 9px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    .rp-w-dot {
        display: inline-block; width: 5px; height: 5px; border-radius: 50%;
        background: #E24B4A; margin-left: 3px; vertical-align: 2px;
    }

    /* Footer */
    .rp-rack-ft {
        padding: 6px 10px; border-top: 0.5px solid rgb(var(--gray-200));
        background: rgb(var(--gray-50)); font-size: 10px; color: rgb(var(--gray-400));
        display: flex; justify-content: space-between; border-radius: 0 0 12px 12px;
    }
    .dark .rp-rack-ft { border-color: rgb(var(--gray-700)); background: rgb(var(--gray-800)); }

    /* Add Rack Card */
    .rp-rack-add {
        flex-shrink: 0; width: 264px; border: 1.5px dashed rgb(var(--gray-300));
        border-radius: 12px; min-height: 200px;
    }
    .dark .rp-rack-add { border-color: rgb(var(--gray-700)); }

    /* ---------- Unracked ---------- */
    .rp-sec-label {
        font-size: 11px; font-weight: 600; color: rgb(var(--gray-500));
        text-transform: uppercase; letter-spacing: .06em;
    }
    .rp-unracked-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 8px; }

    .rp-unc {
        border: 0.5px solid rgb(var(--gray-200)); border-left-width: 3px;
        border-radius: 6px; padding: 8px 10px; cursor: pointer;
        background: #fff; transition: background .12s;
    }
    .dark .rp-unc { border-color: rgb(var(--gray-700)); background: rgb(var(--gray-900)); }
    .rp-unc:hover { background: rgb(var(--gray-50)); }
    .dark .rp-unc:hover { background: rgb(var(--gray-800)); }

    .rp-unc-name {
        font-size: 11px; font-weight: 500; color: rgb(var(--gray-900));
        margin-bottom: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .dark .rp-unc-name { color: rgb(var(--gray-100)); }
    .rp-unc-meta { display: flex; justify-content: space-between; align-items: center; font-size: 10px; gap: 4px; }

    .rp-badge {
        font-size: 9px; padding: 1px 6px; border-radius: 999px;
        background: rgb(var(--gray-100)); color: rgb(var(--gray-500));
        border: 0.5px solid rgb(var(--gray-200));
    }
    .dark .rp-badge { background: rgb(var(--gray-800)); color: rgb(var(--gray-400)); border-color: rgb(var(--gray-700)); }
    .rp-dev-block.rp-dimmed { opacity: 0.2; filter: grayscale(90%); transition: all .2s; }
</style>

{{-- ===================== MARKUP ===================== --}}
<div
    class="rp"
    x-data="{
        draggingDeviceId: null,
        isDragging: false,
        viewMode: 'grid',
        rackSearch: '',
        selectedDeviceType: '',
        isMouseDown: false,
        startX: 0,
        scrollLeft: 0,
        handleWheel(e) {
            if (e.target.closest('.rp-rack-body')) {
                return;
            }
            if (this.viewMode === 'row') {
                e.preventDefault();
                $refs.rackRow.scrollLeft += e.deltaY * 1.5;
            }
        },
        handleMouseDown(e) {
            if (this.isDragging || e.target.closest('.rp-dev-block') || e.target.closest('.rp-unc') || e.target.closest('button') || e.target.closest('input')) return;
            this.isMouseDown = true;
            this.startX = e.pageX - $refs.rackRow.offsetLeft;
            this.scrollLeft = $refs.rackRow.scrollLeft;
        },
        handleMouseLeave() {
            this.isMouseDown = false;
        },
        handleMouseUp() {
            this.isMouseDown = false;
        },
        handleMouseMove(e) {
            if (!this.isMouseDown || this.viewMode !== 'row') return;
            e.preventDefault();
            const x = e.pageX - $refs.rackRow.offsetLeft;
            const walk = (x - this.startX) * 1.8;
            $refs.rackRow.scrollLeft = this.scrollLeft - walk;
        },
        scrollToStart() {
            $refs.rackRow.scrollTo({ left: 0, behavior: 'smooth' });
        },
        scrollToEnd() {
            $refs.rackRow.scrollTo({ left: $refs.rackRow.scrollWidth, behavior: 'smooth' });
        }
    }"
    :class="{ 'rp-is-dragging': isDragging }"
>

    {{-- Location Tabs --}}
    <div class="rp-tabs">
        @foreach($locations as $location)
            <button
                class="rp-tab {{ $activeLocationId === $location->id ? 'active' : '' }}"
                wire:click="selectLocation({{ $location->id }})"
            >
                🏢 {{ $location->name }}@if(($location->racks_count ?? 0) > 0) ({{ $location->racks_count }})@endif
            </button>
        @endforeach

        @if($showAddLocation)
            <div class="rp-loc-form">
                <input
                    type="text"
                    wire:model="newLocationName"
                    placeholder="{{ __('Location Name...') }}"
                    wire:keydown.enter="saveLocation"
                >
                <button class="rp-loc-btn-ok" wire:click="saveLocation">{{ __('Save') }}</button>
                <button class="rp-loc-btn-cancel" wire:click="$set('showAddLocation', false)">{{ __('Cancel') }}</button>
            </div>
        @else
            <button class="rp-tab-add" wire:click="$set('showAddLocation', true)">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                + {{ __('New Location') }}
            </button>
        @endif
    </div>

    {{-- Legend / Device Type Quick Filter --}}
    <div class="rp-legend">
        @foreach($deviceTypes as $dt)
            @php $st = $colorMap[$dt->name] ?? $defaultStyle; @endphp
            <div
                class="rp-leg-item"
                :style="selectedDeviceType === '{{ strtolower($dt->name) }}' ? 'font-weight: 600; border-color: {{ $st['bd'] }}; background: {{ $st['fill'] }}; color: {{ $st['bd'] }};' : ''"
                @click="selectedDeviceType = (selectedDeviceType === '{{ strtolower($dt->name) }}' ? '' : '{{ strtolower($dt->name) }}')"
                style="cursor: pointer; transition: all .15s;"
                title="{{ __('Click to filter by :type', ['type' => $dt->name]) }}"
            >
                <div class="rp-leg-dot" style="background: {{ $st['bd'] }};"></div>
                <span>{{ $dt->name }}</span>
            </div>
        @endforeach
    </div>

    {{-- Responsive Layout & Toolbar --}}
    <div class="rp-toolbar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 11px; font-weight: 500; color: rgb(var(--gray-500));">{{ __('Display Mode:') }}</span>
            <div class="rp-view-toggle">
                <button
                    type="button"
                    class="rp-view-btn"
                    :class="{ 'active': viewMode === 'grid' }"
                    @click="viewMode = 'grid'"
                    title="{{ __('Grid View (Multi-row)') }}"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    {{ __('Grid (Multi-row)') }}
                </button>
                <button
                    type="button"
                    class="rp-view-btn"
                    :class="{ 'active': viewMode === 'row' }"
                    @click="viewMode = 'row'"
                    title="{{ __('Horizontal View (Scroll)') }}"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                    {{ __('Horizontal (Scroll)') }}
                </button>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            {{-- Filter by Device Type --}}
            <div class="rp-search-box">
                <span class="rp-search-icon">🏷️</span>
                <select
                    x-model="selectedDeviceType"
                    style="border: none; outline: none; font-size: 12px; background: transparent; cursor: pointer; color: inherit; padding-right: 6px;"
                >
                    <option value="">{{ __('Device Type: All') }}</option>
                    @foreach($deviceTypes as $dt)
                        <option value="{{ strtolower($dt->name) }}">{{ $dt->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="rp-search-box">
                <span class="rp-search-icon">🔍</span>
                <input
                    type="text"
                    x-model="rackSearch"
                    placeholder="{{ __('Search Rack / Position...') }}"
                />
            </div>

            <template x-if="viewMode === 'row'">
                <div class="rp-nav-group">
                    <button
                        type="button"
                        class="rp-scroll-btn"
                        @click="scrollToStart()"
                        title="{{ __('First Rack') }}"
                    >⏮ {{ __('First Rack') }}</button>

                    <button
                        type="button"
                        class="rp-scroll-btn"
                        @click="$refs.rackRow.scrollBy({ left: -300, behavior: 'smooth' })"
                        title="{{ __('Scroll Left') }}"
                    >◀</button>

                    <button
                        type="button"
                        class="rp-scroll-btn"
                        @click="$refs.rackRow.scrollBy({ left: 300, behavior: 'smooth' })"
                        title="{{ __('Scroll Right') }}"
                    >►</button>

                    <button
                        type="button"
                        class="rp-scroll-btn"
                        @click="scrollToEnd()"
                        title="{{ __('Last Rack') }}"
                    >{{ __('Last Rack') }} ⏭</button>
                </div>
            </template>
        </div>
    </div>

    {{-- Rack Row --}}
    <div
        class="rp-rack-row"
        :class="{ 'grid-mode': viewMode === 'grid', 'is-panning': isMouseDown }"
        x-ref="rackRow"
        @wheel="handleWheel($event)"
        @mousedown="handleMouseDown($event)"
        @mouseleave="handleMouseLeave()"
        @mouseup="handleMouseUp()"
        @mousemove="handleMouseMove($event)"
    >

        @forelse($racks as $index => $rack)
            @php
                $usedPct = $rack->total_u_slots > 0
                    ? min(100, round(($rack->used_u_slots / $rack->total_u_slots) * 100))
                    : 0;
                $barColor  = $usedPct >= 90 ? '#E24B4A' : ($usedPct >= 70 ? '#EF9B0F' : '#1D9E75');
                $panelOpen = $openRackId === $rack->id;

                $slotMap = [];
                $occ     = [];
                foreach ($rack->devices as $device) {
                    if (!$device->u_position) continue;
                    $posStr = trim($device->u_position);
                    $startU = strpos($posStr, '-') !== false
                        ? (int) trim(explode('-', $posStr)[0])
                        : (int) $posStr;
                    $startU = max(1, $startU);
                    $uSize  = max(1, $device->u_size);
                    $slotMap[$startU] = $device;
                    for ($i = 0; $i < $uSize; $i++) $occ[$startU + $i] = true;
                }
            @endphp

            <div
                class="rp-rack {{ $panelOpen ? 'panel-open' : '' }}"
                x-show="!rackSearch || '{{ strtolower($rack->name . ' ' . $rack->position_detail) }}'.includes(rackSearch.toLowerCase())"
            >

                {{-- ── Header ── --}}
                <div
                    class="rp-rack-hd"
                    x-on:dragover.prevent
                    x-on:dragenter.prevent="$el.classList.add('rp-rack-drag-over')"
                    x-on:dragleave="$el.classList.remove('rp-rack-drag-over')"
                    x-on:drop.prevent="$el.classList.remove('rp-rack-drag-over'); isDragging = false; draggingDeviceId = null; $wire.moveDeviceToRackFirstAvailableSlot(event.dataTransfer.getData('text/plain'), {{ $rack->id }})"
                    title="{{ __('Tip: Drop device here to auto-place in the first available U slot of :rack', ['rack' => $rack->name]) }}"
                >
                    <div class="rp-rack-hd-left">
                        <div style="display: flex; align-items: center; gap: 5px; width: 100%;">
                            <span class="rp-rack-idx">#{{ $index + 1 }}</span>
                            <span class="rp-rack-name" title="{{ $rack->name }}">{{ $rack->name }}</span>

                            <div style="display: flex; align-items: center; gap: 4px; margin-left: auto;">
                                {{-- Edit Rack --}}
                                <button
                                    class="rp-hd-add-btn"
                                    wire:click="mountAction('editRack', { rack: {{ $rack->id }} })"
                                    aria-label="{{ __('Edit Rack') }}"
                                    title="{{ __('Edit Rack') }}"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </button>

                                {{-- Duplicate Rack --}}
                                <button
                                    class="rp-hd-add-btn"
                                    wire:click="mountAction('duplicateRack', { rack: {{ $rack->id }} })"
                                    aria-label="{{ __('Duplicate Rack') }}"
                                    title="{{ __('Duplicate Rack') }}"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                </button>
                            </div>
                        </div>

                        @if($rack->position_detail)
                            <div style="font-size: 10px; color: rgb(var(--gray-400)); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; display: flex; align-items: center; gap: 3px;" title="{{ $rack->position_detail }}">
                                <span>📍</span>
                                <span>{{ $rack->position_detail }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="rp-rack-hd-right">
                        <div class="rp-bar-wrap">
                            <div class="rp-bar-fill" style="width: {{ $usedPct }}%; background: {{ $barColor }};"></div>
                        </div>
                        <span class="rp-u-text">{{ $rack->used_u_slots }}/{{ $rack->total_u_slots }}U</span>
                    </div>
                </div>

                {{-- ── U-Slot body ── --}}
                <div class="rp-rack-body">
                    @php $u = 1; @endphp
                    @while($u <= $rack->total_u_slots)
                        @if(isset($slotMap[$u]))
                            @php
                                $device  = $slotMap[$u];
                                $uSize   = max(1, $device->u_size);
                                $rowH    = $uSize * 26;
                                $style   = getStyle($device, $colorMap, $defaultStyle);
                                $expired = $device->warranty_expiration
                                    && \Carbon\Carbon::parse($device->warranty_expiration)->isPast();
                            @endphp
                            <div class="rp-u-row" style="height: {{ $rowH }}px; min-height: {{ $rowH }}px;">
                                <span class="rp-u-num">{{ $u }}</span>
                                <div class="rp-u-slot">
                                    <div
                                        class="rp-dev-block"
                                        :class="{ 'rp-dimmed': selectedDeviceType && '{{ strtolower($device->deviceType?->name ?? '') }}' !== selectedDeviceType }"
                                        style="background: {{ $style['fill'] }}; border-color: {{ $style['bd'] }};"
                                        x-on:click="if (isDragging) return; $wire.mountAction('editDevice', { device: {{ $device->id }} })"
                                        draggable="true"
                                        x-on:dragstart="
                                            isDragging = true;
                                            draggingDeviceId = '{{ $device->id }}';
                                            event.dataTransfer.setData('text/plain', '{{ $device->id }}');
                                            event.dataTransfer.effectAllowed = 'move';
                                        "
                                        x-on:dragend="
                                            isDragging = false;
                                            draggingDeviceId = null;
                                        "
                                        title="{{ __('Drag to move device to another rack or U slot (Click to edit)') }}"
                                    >
                                        <div class="rp-dev-name">
                                            {{ $device->device_name }}
                                            @if($expired)
                                                <span class="rp-w-dot" title="{{ __('Warranty expired') }}"></span>
                                            @endif
                                        </div>
                                        @if($uSize > 1)
                                            <div class="rp-dev-type" style="color: {{ $style['tx'] }};">
                                                {{ $device->deviceType?->name ?? 'Unknown' }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @php $u += $uSize; @endphp

                        @elseif(!isset($occ[$u]))
                            <div class="rp-u-row">
                                <span class="rp-u-num">{{ $u }}</span>
                                <div
                                    class="rp-u-slot rp-u-slot-empty"
                                    wire:click="mountAction('createDeviceInMap', { rack: {{ $rack->id }}, u_position: {{ $u }} })"
                                    x-on:dragover.prevent
                                    x-on:dragenter.prevent="$el.classList.add('rp-drag-over')"
                                    x-on:dragleave="$el.classList.remove('rp-drag-over')"
                                    x-on:drop.prevent="$el.classList.remove('rp-drag-over'); isDragging = false; draggingDeviceId = null; $wire.moveDeviceToSlot(event.dataTransfer.getData('text/plain'), {{ $rack->id }}, {{ $u }})"
                                    title="{{ __('Add device to U:u (or drop device here)', ['u' => $u]) }}"
                                >
                                    <span class="rp-empty-hint">+ U{{ $u }}</span>
                                </div>
                            </div>
                            @php $u++; @endphp

                        @else
                            @php $u++; @endphp
                        @endif
                    @endwhile
                </div>

                {{-- ── Footer ── --}}
                <div class="rp-rack-ft">
                    <span>{{ $rack->total_u_slots }}U</span>
                    <span>{{ $rack->devices->count() }} {{ __('devices') }}</span>
                    <span>{{ $rack->remaining_u_slots }}U {{ __('empty') }}</span>
                </div>

            </div>{{-- .rp-rack --}}

        @empty
            <div style="padding: 48px; text-align: center; font-size: 13px; color: rgb(var(--gray-400)); width: 100%;">
                {{ __('No racks found in this location.') }}
            </div>
        @endforelse

        {{-- Add Device card --}}
        <div class="rp-rack-add" style="display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all .15s;" wire:click="mountAction('createDeviceInMap')">
            <div style="text-align: center; color: rgb(var(--gray-400)); padding: 32px 0;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin: 0 auto 8px;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="16"></line>
                    <line x1="8" y1="12" x2="16" y2="12"></line>
                </svg>
                <div style="font-size: 13px; font-weight: 500;">+ {{ __('Add Device') }}</div>
            </div>
        </div>

    </div>{{-- .rp-rack-row --}}

    {{-- Unracked / Off-Rack devices drop zone --}}
    <div
        class="rp-unracked-zone"
        style="margin-top: 24px; padding: 14px 16px; border-radius: 12px; border: 1.5px dashed rgb(var(--gray-300)); transition: all .15s;"
        x-on:dragover.prevent
        x-on:dragenter.prevent="$el.classList.add('rp-drag-over')"
        x-on:dragleave="$el.classList.remove('rp-drag-over')"
        x-on:drop.prevent="$el.classList.remove('rp-drag-over'); isDragging = false; draggingDeviceId = null; $wire.unrackDevice(event.dataTransfer.getData('text/plain'))"
    >
        <div style="margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
            <div class="rp-sec-label" style="margin: 0; display: flex; align-items: center; gap: 6px;">
                <span>📡</span>
                <span>{{ __('Off-Rack Devices') }} ({{ $unrackedDevices->count() }})</span>
            </div>

            <div style="display: flex; align-items: center; gap: 8px;">
                <button
                    type="button"
                    class="rp-tab-add"
                    style="border-style: solid; font-weight: 500; border-color: rgb(var(--gray-300)); color: rgb(var(--gray-700)); background: #fff;"
                    wire:click="mountAction('createDeviceInMap')"
                >
                    + {{ __('Add Off-Rack Device') }}
                </button>
                <span style="font-size: 11px; font-weight: 400; color: rgb(var(--gray-400));">{{ __('💡 Drag a device here to unmount it from the rack') }}</span>
            </div>
        </div>

        @if($unrackedDevices->isNotEmpty())
            <div class="rp-unracked-grid">
                @foreach($unrackedDevices as $device)
                    @php
                        $style = getStyle($device, $colorMap, $defaultStyle);
                        $devTypeName = strtolower(($device->deviceType?->name ?? '') . ' ' . $device->device_name);
                        $icon = '📦';
                        if (str_contains($devTypeName, 'wifi') || str_contains($devTypeName, 'access point') || str_contains($devTypeName, 'ap')) {
                            $icon = '📡';
                        } elseif (str_contains($devTypeName, 'loa') || str_contains($devTypeName, 'speaker') || str_contains($devTypeName, 'sound') || str_contains($devTypeName, 'ampli')) {
                            $icon = '🔊';
                        } elseif (str_contains($devTypeName, 'camera') || str_contains($devTypeName, 'cctv') || str_contains($devTypeName, 'nvr') || str_contains($devTypeName, 'dvr')) {
                            $icon = '📹';
                        } elseif (str_contains($devTypeName, 'printer') || str_contains($devTypeName, 'máy in')) {
                            $icon = '🖨️';
                        }
                    @endphp
                    <div
                        class="rp-unc"
                        x-show="!selectedDeviceType || '{{ strtolower($device->deviceType?->name ?? '') }}' === selectedDeviceType"
                        style="border-left-color: {{ $style['bd'] }};"
                        x-on:click="if (isDragging) return; $wire.mountAction('editDevice', { device: {{ $device->id }} })"
                        draggable="true"
                        x-on:dragstart="
                            isDragging = true;
                            draggingDeviceId = '{{ $device->id }}';
                            event.dataTransfer.setData('text/plain', '{{ $device->id }}');
                            event.dataTransfer.effectAllowed = 'move';
                        "
                        x-on:dragend="
                            isDragging = false;
                            draggingDeviceId = null;
                        "
                        title="{{ __('Drag to move device to another rack or U slot (Click to edit)') }}"
                    >
                        <div class="rp-unc-name">
                            <span style="font-size: 11px; margin-right: 3px;">{{ $icon }}</span>
                            {{ $device->device_name }}
                        </div>
                        <div class="rp-unc-meta">
                            <span style="color: {{ $style['tx'] }}; font-size: 10px;">
                                {{ $device->deviceType?->name ?? 'Unknown' }}
                            </span>
                            <span class="rp-badge">{{ $device->status }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div style="font-size: 12px; color: rgb(var(--gray-400)); font-style: italic; padding: 8px 0; text-align: center;">
                {{ __('All devices have been mounted into racks. Drag a device here to unmount it.') }}
            </div>
        @endif
    </div>

</div>{{-- .rp --}}

</x-filament-panels::page>