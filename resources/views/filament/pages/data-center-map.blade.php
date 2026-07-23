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

    /* ---------- Tabs ---------- */
    .rp-tabs { display: flex; flex-wrap: wrap; gap: 4px; margin-bottom: 16px; align-items: center; }

    .rp-tab {
        padding: 5px 14px; border-radius: 999px; font-size: 12px; font-weight: 500;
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
    .rp-legend { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; }
    .rp-leg-item { display: flex; align-items: center; gap: 5px; font-size: 11px; color: rgb(var(--gray-500)); }
    .rp-leg-dot { width: 7px; height: 7px; border-radius: 2px; flex-shrink: 0; }

    /* ---------- Rack row ---------- */
    .rp-rack-row {
        display: flex; gap: 14px; overflow-x: auto;
        padding-bottom: 10px; align-items: flex-start;
    }
    .rp-rack-row::-webkit-scrollbar { height: 3px; }
    .rp-rack-row::-webkit-scrollbar-thumb { background: rgb(var(--gray-200)); border-radius: 2px; }

    /* ---------- Rack card ---------- */
    .rp-rack {
        flex-shrink: 0; width: 264px; position: relative;
        border: 0.5px solid rgb(var(--gray-200)); border-radius: 12px;
        background: #fff;
    }
    .dark .rp-rack { border-color: rgb(var(--gray-700)); background: rgb(var(--gray-900)); }

    /* When panel is open the card needs overflow:visible so dropdown shows outside */
    .rp-rack.panel-open { overflow: visible; }
    .rp-rack:not(.panel-open) { overflow: hidden; }

    /* Header */
    .rp-rack-hd {
        padding: 9px 10px 9px 12px;
        border-bottom: 0.5px solid rgb(var(--gray-200));
        background: rgb(var(--gray-50));
        display: flex; align-items: center; justify-content: space-between; gap: 6px;
        border-radius: 12px 12px 0 0;
    }
    .dark .rp-rack-hd { border-color: rgb(var(--gray-700)); background: rgb(var(--gray-800)); }

    .rp-rack-hd-left { display: flex; align-items: center; gap: 6px; min-width: 0; flex: 1; }
    .rp-rack-name {
        font-size: 13px; font-weight: 500; color: rgb(var(--gray-900));
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .dark .rp-rack-name { color: rgb(var(--gray-100)); }

    /* + button next to rack name */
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
    .rp-hd-add-btn.open {
        background: rgb(var(--gray-900)); color: #fff; border-color: transparent;
    }
    .dark .rp-hd-add-btn.open { background: #fff; color: rgb(var(--gray-900)); }

    /* Usage bar */
    .rp-rack-hd-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    .rp-bar-wrap { width: 40px; height: 3px; background: rgb(var(--gray-200)); border-radius: 2px; overflow: hidden; }
    .dark .rp-bar-wrap { background: rgb(var(--gray-700)); }
    .rp-bar-fill { height: 100%; border-radius: 2px; }
    .rp-u-text { font-size: 10px; color: rgb(var(--gray-400)); white-space: nowrap; }

    /* ---------- Add-device dropdown ---------- */
    .rp-dev-dropdown {
        position: absolute; top: calc(100% - 1px);
        left: -0.5px; right: -0.5px; z-index: 50;
        background: #fff;
        border: 0.5px solid rgb(var(--gray-300));
        border-top: none;
        border-radius: 0 0 10px 10px;
        padding: 10px 12px;
        display: flex; flex-direction: column; gap: 8px;
    }
    .dark .rp-dev-dropdown {
        background: rgb(var(--gray-900)); border-color: rgb(var(--gray-600));
    }

    .rp-field { display: flex; flex-direction: column; gap: 3px; }
    .rp-field label {
        font-size: 9px; color: rgb(var(--gray-400)); font-weight: 500;
        text-transform: uppercase; letter-spacing: .05em;
    }
    .rp-field input, .rp-field select {
        font-size: 12px; padding: 5px 8px;
        border: 0.5px solid rgb(var(--gray-300)); border-radius: 6px;
        background: #fff; color: rgb(var(--gray-900)); width: 100%;
    }
    .dark .rp-field input, .dark .rp-field select {
        background: rgb(var(--gray-800)); border-color: rgb(var(--gray-600));
        color: rgb(var(--gray-100));
    }
    .rp-field input:focus, .rp-field select:focus {
        outline: none; border-color: rgb(var(--gray-500));
    }

    .rp-btn-row { display: flex; gap: 6px; }
    .rp-btn-pri {
        flex: 1; padding: 6px; font-size: 12px; font-weight: 500;
        border: 0.5px solid rgb(var(--gray-900)); border-radius: 6px;
        background: rgb(var(--gray-900)); color: #fff; cursor: pointer; transition: opacity .12s;
    }
    .rp-btn-pri:hover { opacity: .82; }
    .dark .rp-btn-pri { background: #fff; color: rgb(var(--gray-900)); border-color: #fff; }

    .rp-btn-sec {
        padding: 6px 10px; font-size: 12px;
        border: 0.5px solid rgb(var(--gray-200)); border-radius: 6px;
        background: transparent; color: rgb(var(--gray-500)); cursor: pointer; transition: all .12s;
    }
    .rp-btn-sec:hover { background: rgb(var(--gray-100)); color: rgb(var(--gray-800)); }
    .dark .rp-btn-sec { border-color: rgb(var(--gray-700)); color: rgb(var(--gray-400)); }
    .dark .rp-btn-sec:hover { background: rgb(var(--gray-800)); }

    /* ---------- Rack body ---------- */
    .rp-rack-body { padding: 8px; max-height: 360px; overflow-y: auto; }
    .rp-rack-body::-webkit-scrollbar { width: 2px; }
    .rp-rack-body::-webkit-scrollbar-thumb { background: rgb(var(--gray-200)); border-radius: 2px; }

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

    /* Rack footer */
    .rp-rack-ft {
        padding: 7px 12px;
        border-top: 0.5px solid rgb(var(--gray-200));
        background: rgb(var(--gray-50));
        display: flex; gap: 10px; font-size: 10px; color: rgb(var(--gray-400));
        border-radius: 0 0 12px 12px;
    }
    .dark .rp-rack-ft { border-color: rgb(var(--gray-700)); background: rgb(var(--gray-800)); }

    /* ---------- Add-rack card ---------- */
    .rp-rack-add {
        flex-shrink: 0; width: 264px;
        border: 0.5px dashed rgb(var(--gray-300)); border-radius: 12px;
        background: transparent; overflow: hidden;
    }
    .dark .rp-rack-add { border-color: rgb(var(--gray-600)); }

    .rp-rack-add-hd {
        padding: 9px 12px;
        border-bottom: 0.5px solid rgb(var(--gray-200));
        background: rgb(var(--gray-50));
        font-size: 13px; font-weight: 500; color: rgb(var(--gray-400));
        border-radius: 12px 12px 0 0;
    }
    .dark .rp-rack-add-hd {
        border-color: rgb(var(--gray-700)); background: rgb(var(--gray-800));
        color: rgb(var(--gray-500));
    }
    .rp-rack-add-body { padding: 12px; display: flex; flex-direction: column; gap: 8px; }

    /* ---------- Unracked ---------- */
    .rp-sec-label {
        font-size: 10px; font-weight: 500; color: rgb(var(--gray-400));
        text-transform: uppercase; letter-spacing: .06em; margin: 24px 0 10px;
    }
    .rp-unracked-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(152px, 1fr)); gap: 7px; }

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
</style>

{{-- ===================== MARKUP ===================== --}}
<div class="rp">

    {{-- Location Tabs --}}
    <div class="rp-tabs">
        @foreach($locations as $location)
            <button
                class="rp-tab {{ $activeLocationId === $location->id ? 'active' : '' }}"
                wire:click="setActiveLocation({{ $location->id }})"
            >
                {{ $location->name }}
            </button>
        @endforeach

        @if($addingLocation)
            <div class="rp-loc-form">
                <input
                    type="text"
                    wire:model.defer="newLocationName"
                    wire:keydown.enter="saveLocation"
                    wire:keydown.escape="$set('addingLocation', false)"
                    placeholder="Tên location..."
                    autofocus
                />
                <button class="rp-loc-btn-ok"     wire:click="saveLocation">Thêm</button>
                <button class="rp-loc-btn-cancel"  wire:click="$set('addingLocation', false)">Hủy</button>
            </div>
        @else
            <button class="rp-tab-add" wire:click="$set('addingLocation', true)">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Thêm location
            </button>
        @endif
    </div>

    {{-- Legend --}}
    <div class="rp-legend">
        @foreach($deviceTypes as $index => $dt)
            @php $c = $palette[$index % count($palette)]; @endphp
            <div class="rp-leg-item">
                <div class="rp-leg-dot" style="background: {{ $c['bd'] }};"></div>
                <span>{{ $dt->name }}</span>
            </div>
        @endforeach
    </div>

    {{-- Rack Row --}}
    <div class="rp-rack-row">

        @forelse($racks as $rack)
            @php
                $usedPct = $rack->total_u_slots > 0
                    ? min(100, round(($rack->used_u_slots / $rack->total_u_slots) * 100))
                    : 0;
                $barColor   = $usedPct >= 90 ? '#E24B4A' : '#1D9E75';
                $panelOpen  = in_array($rack->id, $openRackPanels ?? []);

                $slotMap = [];
                $occ     = [];
                foreach ($rack->devices->whereNotNull('u_position') as $device) {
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

            <div class="rp-rack {{ $panelOpen ? 'panel-open' : '' }}">

                {{-- ── Header ── --}}
                <div class="rp-rack-hd">
                    <div class="rp-rack-hd-left">
                        <span class="rp-rack-name">{{ $rack->name }}</span>

                        {{-- + button to create device --}}
                        <button
                            class="rp-hd-add-btn"
                            wire:click="mountAction('createDeviceInMap', { rack: {{ $rack->id }} })"
                            aria-label="{{ __('Add Device') }}"
                            title="{{ __('Add Device') }}"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                        </button>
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
                                        style="background: {{ $style['fill'] }}; border-color: {{ $style['bd'] }};"
                                        wire:click="mountAction('editDevice', { device: {{ $device->id }} })"
                                    >
                                        <div class="rp-dev-name">
                                            {{ $device->device_name }}
                                            @if($expired)
                                                <span class="rp-w-dot" title="Hết hạn bảo hành"></span>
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
                                <div class="rp-u-slot"></div>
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
                    <span>{{ $rack->devices->count() }} thiết bị</span>
                    <span>{{ $rack->remaining_u_slots }}U trống</span>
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
                <div style="font-size: 13px; font-weight: 500;">Thêm Thiết Bị</div>
            </div>
        </div>

    </div>{{-- .rp-rack-row --}}

    {{-- Unracked devices --}}
    @if($unrackedDevices->isNotEmpty())
        <div class="rp-sec-label">Thiết bị chưa lắp rack</div>
        <div class="rp-unracked-grid">
            @foreach($unrackedDevices as $device)
                @php $style = getStyle($device, $colorMap, $defaultStyle); @endphp
                <div
                    class="rp-unc"
                    style="border-left-color: {{ $style['bd'] }};"
                    wire:click="mountAction('editDevice', { device: {{ $device->id }} })"
                >
                    <div class="rp-unc-name">{{ $device->device_name }}</div>
                    <div class="rp-unc-meta">
                        <span style="color: {{ $style['tx'] }}; font-size: 10px;">
                            {{ $device->deviceType?->name ?? 'Unknown' }}
                        </span>
                        <span class="rp-badge">{{ $device->status }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>{{-- .rp --}}

<x-filament-actions::modals />
</x-filament-panels::page>