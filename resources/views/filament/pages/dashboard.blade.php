<x-filament-panels::page>

@push('styles')
<style>
    .bar-svg { width: 100%; height: 8px; display: block; overflow: hidden; border-radius: 4px; }
</style>
@endpush

<div class="space-y-6">

    {{-- Filters --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow p-6">
        <h2 class="text-lg font-semibold mb-4">{{ __('Filters') }}</h2>
        {{ $this->form }}
    </div>



    {{-- ══════════════════════════════
         Assets overview
    ══════════════════════════════ --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow p-6 space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <h2 class="text-lg font-semibold">{{ __('Assets overview') }}</h2>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                @php
                    $byCat = $assetStats['by_category'] ?? [];
                    $catFilters = ($filters['factory_id'] ?? 'all') !== 'all'
                        ? ['tableFilters' => ['factory_id' => ['value' => $filters['factory_id']]]]
                        : [];
                @endphp
                <a href="{{ \App\Filament\Resources\AssignmentResource::getUrl('index', $catFilters, panel: 'admin') }}"
                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 hover:bg-blue-100 dark:bg-blue-950/60 dark:text-blue-300 font-semibold">
                    {{ __('Computers') }}: {{ $byCat['computer'] ?? 0 }}
                </a>
                <a href="{{ \App\Filament\Resources\MonitorResource::getUrl('index', $catFilters, panel: 'admin') }}"
                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-950/60 dark:text-indigo-300 font-semibold">
                    {{ __('Monitors') }}: {{ $byCat['monitor'] ?? 0 }}
                </a>
                <a href="{{ \App\Filament\Resources\ToolResource::getUrl('index', $catFilters, panel: 'admin') }}"
                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold">
                    {{ __('Tools & Equipment') }}: {{ $byCat['tool'] ?? 0 }}
                </a>
            </div>
        </div>
        @if(!empty($assetStats['by_factory']))
            <div class="flex flex-wrap items-center gap-2 text-xs pt-1">
                <span class="text-gray-500 font-medium">{{ __('By Factory') }}:</span>
                @foreach($assetStats['by_factory'] as $f)
                    <a href="{{ \App\Filament\Resources\AssetResource::getUrl('index', ['tableFilters' => ['factory_id' => ['value' => $f['id']]]], panel: 'admin') }}"
                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 hover:border-primary-400 transition">
                        <span class="font-medium text-gray-700 dark:text-gray-200">{{ $f['name'] }}</span>
                        <span class="font-bold text-primary-600 dark:text-primary-400">{{ $f['qty'] }}</span>
                    </a>
                @endforeach
                @if(($assetStats['unassigned_factory_qty'] ?? 0) > 0)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-dashed border-gray-300 dark:border-gray-700 text-gray-500">
                        {{ __('Unassigned Factory') }}: <strong>{{ $assetStats['unassigned_factory_qty'] }}</strong>
                    </span>
                @endif
            </div>
        @endif
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

            {{-- ── Card 1: Total + Donut pie theo hardware type ── --}}
            <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <p class="text-sm text-gray-500">{{ __('Total assets') }}</p>
                @php
                    // Hiển thị tổng nhất quán với pie chart (by_hardware_type)
                    $hwTotal = array_sum($assetStats['by_hardware_type'] ?? []);
                @endphp
                <p class="text-2xl font-bold mb-3">{{ $hwTotal }}</p>

                @php
                    /*
                     * Pie chart dùng $assetStats['by_hardware_type']
                     * (Laptop, PC, Monitor, … từ bảng hardware_types)
                     */
                    $pieData   = $assetStats['by_hardware_type'] ?? [];
                    $pieTotal  = array_sum($pieData);
                    $pieColors = [
                        '#3b82f6','#10b981','#f59e0b','#ef4444',
                        '#8b5cf6','#06b6d4','#f97316','#84cc16',
                        '#ec4899','#14b8a6',
                    ];

                    $cx = 60; $cy = 60; $r = 50;
                    $slices     = [];
                    $startAngle = -90;

                    if ($pieTotal > 0) {
                        $colorIdx = 0;
                        foreach ($pieData as $label => $val) {
                            $angleDeg = ($val / $pieTotal) * 360;
                            // Nếu chỉ có 1 loại → vẽ circle thay arc (arc 360° bị lỗi SVG)
                            if (count($pieData) === 1) {
                                $slices[] = [
                                    'label'     => $label ?: __('Unknown'),
                                    'val'       => $val,
                                    'pct'       => 100,
                                    'color'     => $pieColors[0],
                                    'singleFull'=> true,
                                ];
                                break;
                            }
                            $endAngle = $startAngle + $angleDeg;
                            $startRad = deg2rad($startAngle);
                            $endRad   = deg2rad($endAngle);
                            $x1 = round($cx + $r * cos($startRad), 3);
                            $y1 = round($cy + $r * sin($startRad), 3);
                            $x2 = round($cx + $r * cos($endRad), 3);
                            $y2 = round($cy + $r * sin($endRad), 3);
                            $slices[] = [
                                'label'      => $label ?: __('Unknown'),
                                'val'        => $val,
                                'pct'        => round(($val / $pieTotal) * 100),
                                'color'      => $pieColors[$colorIdx % count($pieColors)],
                                'path'       => "M $cx $cy L $x1 $y1 A $r $r 0 " . ($angleDeg > 180 ? 1 : 0) . " 1 $x2 $y2 Z",
                                'singleFull' => false,
                            ];
                            $startAngle = $endAngle;
                            $colorIdx++;
                        }
                    }
                @endphp

                @if($pieTotal > 0)
                    {{-- Pie chart full width --}}
                    <svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg"
                         style="width:100%;max-width:180px;height:auto;display:block;margin:0 auto;">
                        @foreach($slices as $slice)
                            @if($slice['singleFull'] ?? false)
                                <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $r }}" fill="{{ $slice['color'] }}">
                                    <title>{{ $slice['label'] }}: {{ $slice['val'] }} (100%)</title>
                                </circle>
                            @else
                                <path d="{{ $slice['path'] }}" fill="{{ $slice['color'] }}">
                                    <title>{{ $slice['label'] }}: {{ $slice['val'] }} ({{ $slice['pct'] }}%)</title>
                                </path>
                            @endif
                        @endforeach
                        {{-- Donut hole --}}
                        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="32" fill="white"/>
                        <text x="{{ $cx }}" y="{{ $cy - 5 }}" text-anchor="middle"
                              font-size="15" font-weight="bold" fill="#111827">{{ $pieTotal }}</text>
                        <text x="{{ $cx }}" y="{{ $cy + 11 }}" text-anchor="middle"
                              font-size="8" fill="#6b7280">{{ __('hardware') }}</text>
                    </svg>

                    {{-- Legend bên dưới pie --}}
                    <div class="mt-3 space-y-1.5">
                        @foreach($slices as $slice)
                            <div class="flex items-center gap-2 text-xs">
                                <svg width="10" height="10" style="flex-shrink:0;">
                                    <rect width="10" height="10" rx="2" fill="{{ $slice['color'] }}"/>
                                </svg>
                                <span class="text-gray-600 dark:text-gray-400 flex-1">{{ $slice['label'] }}</span>
                                <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $slice['val'] }}</span>
                                <span class="text-gray-400">({{ $slice['pct'] }}%)</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-400 mt-2">{{ __('No hardware type data.') }}</p>
                @endif
            </div>


            {{-- ── Card 2: By asset type (progress bars) ── --}}
            <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <p class="text-sm text-gray-500 mb-3">{{ __('By type') }}</p>
                @php
                    $assetTypeData = $assetStats['by_type'] ?? [];
                    $assetTypeMax  = $assetTypeData ? (int) max(array_values($assetTypeData)) : 0;
                @endphp
                @if($assetTypeData)
                    <div class="space-y-3">
                        @foreach($assetTypeData as $type => $qty)
                            @php $fillW = $assetTypeMax > 0 ? max(20, (int) round(($qty / $assetTypeMax) * 1000)) : 0; @endphp
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="capitalize text-gray-600 dark:text-gray-400">{{ $type ?: __('Unknown') }}</span>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $qty }}</span>
                                </div>
                                <svg viewBox="0 0 1000 8" class="bar-svg" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                                    <rect x="0" y="0" width="1000" height="8" fill="#e5e7eb"/>
                                    <rect x="0" y="0" width="{{ $fillW }}" height="8" fill="#3b82f6"/>
                                </svg>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">{{ __('No data.') }}</p>
                @endif
            </div>

            {{-- ── Card 3: Top departments ── --}}
            <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <p class="text-sm text-gray-500 mb-3">{{ __('Top departments (assigned)') }}</p>
                @php
                    $assetDeptData = $assetStats['by_department'] ?? [];
                    $assetDeptMax  = $assetDeptData ? (int) max(array_values($assetDeptData)) : 0;
                @endphp
                @if($assetDeptData)
                    <div class="space-y-3">
                        @foreach($assetDeptData as $dept => $qty)
                            @php $fillW = $assetDeptMax > 0 ? max(20, (int) round(($qty / $assetDeptMax) * 1000)) : 0; @endphp
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-gray-600 dark:text-gray-400">{{ $dept ?: __('N/A') }}</span>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $qty }}</span>
                                </div>
                                <svg viewBox="0 0 1000 8" class="bar-svg" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                                    <rect x="0" y="0" width="1000" height="8" fill="#e5e7eb"/>
                                    <rect x="0" y="0" width="{{ $fillW }}" height="8" fill="#6366f1"/>
                                </svg>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">{{ __('No assignments.') }}</p>
                @endif
            </div>

        </div>

        {{-- ── BitLocker Coverage (Laptop & Desktop) ── --}}
        @php
            $bl = $bitlockerStats ?? [];
            $blTotal = (int) ($bl['total_computers'] ?? 0);
            $blEnabled = (int) ($bl['enabled_total'] ?? 0);
            $blNotEnabled = (int) ($bl['not_enabled_total'] ?? 0);
            $blPct = (float) ($bl['coverage_pct'] ?? 0);
            $blLaptop = $bl['laptop'] ?? ['total' => 0, 'enabled' => 0, 'not_enabled' => 0, 'pct' => 0, 'type_ids' => [1]];
            $blDesktop = $bl['desktop'] ?? ['total' => 0, 'enabled' => 0, 'not_enabled' => 0, 'pct' => 0, 'type_ids' => [2]];
            $laptopTypeId = $blLaptop['type_ids'][0] ?? 1;
            $desktopTypeId = $blDesktop['type_ids'][0] ?? 2;
        @endphp
        <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">{{ __('BitLocker Overview') }}</span>
                    <span class="text-xs text-gray-500">
                        ({{ __('Laptop & Desktop') }}@if(!empty($bl['excluded_status_names'])) • {{ __('Excluded: :statuses', ['statuses' => implode(', ', array_map(fn($s) => __($s), $bl['excluded_status_names']))]) }}@endif)
                    </span>
                </div>
                <div class="flex items-center gap-3 text-xs">
                    <a href="{{ \App\Filament\Resources\AssignmentResource::getUrl('index', ['tableFilters' => ['bitlocker_status' => ['value' => 'enabled']]]) }}"
                       class="text-emerald-600 dark:text-emerald-400 hover:underline font-medium">
                        {{ __('Enabled') }}: {{ $blEnabled }}/{{ $blTotal }} ({{ $blPct }}%)
                    </a>
                    <span class="text-gray-300 dark:text-gray-600">|</span>
                    <a href="{{ \App\Filament\Resources\AssignmentResource::getUrl('index', ['tableFilters' => ['bitlocker_status' => ['value' => 'not_enabled']]]) }}"
                       class="text-amber-600 dark:text-amber-400 hover:underline font-medium">
                        {{ __('BitLocker Not Enabled') }}: {{ $blNotEnabled }}
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                {{-- Total BitLocker --}}
                @php
                    $blGrandTotal = $bl['grand_total'] ?? $blTotal;
                    $blPending = $bl['pending_total'] ?? $blNotEnabled;
                    $blCannot = $bl['cannot_install_total'] ?? 0;
                    $totalFillW = $blGrandTotal > 0 ? (int) round(($blEnabled / $blGrandTotal) * 1000) : 0;
                @endphp
                <a href="{{ \App\Filament\Resources\AssignmentResource::getUrl('index', ['tableFilters' => ['bitlocker_status' => ['value' => 'enabled']]]) }}"
                   class="block rounded-lg bg-gray-50 dark:bg-gray-800/60 p-3 hover:ring-1 hover:ring-emerald-400 transition">
                    <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                        <span>{{ __('BitLocker Enabled') }}</span>
                        <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ $blPct }}%</span>
                    </div>
                    <p class="text-xl font-bold text-gray-900 dark:text-white mb-2">
                        {{ $blEnabled }} <span class="text-sm font-normal text-gray-400">/ {{ $blGrandTotal }}</span>
                    </p>
                    <svg viewBox="0 0 1000 8" class="bar-svg" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                        <rect x="0" y="0" width="1000" height="8" fill="#e5e7eb"/>
                        <rect x="0" y="0" width="{{ $totalFillW }}" height="8" fill="#10b981"/>
                    </svg>
                    <p class="text-[11px] text-gray-500 mt-1.5">
                        {{ __('Not installed: :pending • Installed: :enabled • Cannot install: :cannot • Total: :total', ['pending' => $blPending, 'enabled' => $blEnabled, 'cannot' => $blCannot, 'total' => $blGrandTotal]) }}
                    </p>
                </a>

                {{-- Laptop BitLocker --}}
                @php
                    $laptopGrand = $blLaptop['grand_total'] ?? $blLaptop['total'];
                    $laptopPending = $blLaptop['pending'] ?? $blLaptop['not_enabled'];
                    $laptopCannot = $blLaptop['cannot_install'] ?? 0;
                    $laptopFillW = $laptopGrand > 0 ? (int) round(($blLaptop['enabled'] / $laptopGrand) * 1000) : 0;
                @endphp
                <a href="{{ \App\Filament\Resources\AssignmentResource::getUrl('index', ['tableFilters' => ['hardware_type' => ['value' => (string) $laptopTypeId], 'bitlocker_status' => ['value' => 'enabled']]]) }}"
                   class="block rounded-lg bg-gray-50 dark:bg-gray-800/60 p-3 hover:ring-1 hover:ring-blue-400 transition">
                    <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                        <span>{{ __('Laptop') }}</span>
                        <span class="font-semibold text-blue-600 dark:text-blue-400">{{ $blLaptop['pct'] }}%</span>
                    </div>
                    <p class="text-xl font-bold text-gray-900 dark:text-white mb-2">
                        {{ $blLaptop['enabled'] }} <span class="text-sm font-normal text-gray-400">/ {{ $laptopGrand }}</span>
                    </p>
                    <svg viewBox="0 0 1000 8" class="bar-svg" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                        <rect x="0" y="0" width="1000" height="8" fill="#e5e7eb"/>
                        <rect x="0" y="0" width="{{ $laptopFillW }}" height="8" fill="#3b82f6"/>
                    </svg>
                    <p class="text-[11px] text-gray-500 mt-1.5">
                        {{ __('Not installed: :pending • Installed: :enabled • Cannot install: :cannot • Total: :total', ['pending' => $laptopPending, 'enabled' => $blLaptop['enabled'], 'cannot' => $laptopCannot, 'total' => $laptopGrand]) }}
                    </p>
                </a>

                {{-- Desktop BitLocker --}}
                @php
                    $desktopGrand = $blDesktop['grand_total'] ?? $blDesktop['total'];
                    $desktopPending = $blDesktop['pending'] ?? $blDesktop['not_enabled'];
                    $desktopCannot = $blDesktop['cannot_install'] ?? 0;
                    $desktopFillW = $desktopGrand > 0 ? (int) round(($blDesktop['enabled'] / $desktopGrand) * 1000) : 0;
                @endphp
                <a href="{{ \App\Filament\Resources\AssignmentResource::getUrl('index', ['tableFilters' => ['hardware_type' => ['value' => (string) $desktopTypeId], 'bitlocker_status' => ['value' => 'enabled']]]) }}"
                   class="block rounded-lg bg-gray-50 dark:bg-gray-800/60 p-3 hover:ring-1 hover:ring-indigo-400 transition">
                    <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                        <span>{{ __('Desktop') }}</span>
                        <span class="font-semibold text-indigo-600 dark:text-indigo-400">{{ $blDesktop['pct'] }}%</span>
                    </div>
                    <p class="text-xl font-bold text-gray-900 dark:text-white mb-2">
                        {{ $blDesktop['enabled'] }} <span class="text-sm font-normal text-gray-400">/ {{ $desktopGrand }}</span>
                    </p>
                    <svg viewBox="0 0 1000 8" class="bar-svg" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                        <rect x="0" y="0" width="1000" height="8" fill="#e5e7eb"/>
                        <rect x="0" y="0" width="{{ $desktopFillW }}" height="8" fill="#6366f1"/>
                    </svg>
                    <p class="text-[11px] text-gray-500 mt-1.5">
                        {{ __('Not installed: :pending • Installed: :enabled • Cannot install: :cannot • Total: :total', ['pending' => $desktopPending, 'enabled' => $blDesktop['enabled'], 'cannot' => $desktopCannot, 'total' => $desktopGrand]) }}
                    </p>
                </a>
            </div>

            {{-- Reasons why BitLocker is not installed --}}
            @if(!empty($bl['reasons_breakdown']))
                <div class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-700">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                            {{ __('Not Installed (With Reason / Exempt)') }}:
                        </span>
                        @foreach($bl['reasons_breakdown'] as $rItem)
                            <a href="{{ \App\Filament\Resources\AssignmentResource::getUrl('index', ['tableFilters' => ['bitlocker_status' => ['value' => 'not_applicable']]]) }}"
                               class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs bg-amber-50 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800 hover:bg-amber-100 transition">
                                <span class="font-medium">{{ $rItem['reason'] }}:</span>
                                <span class="font-bold">{{ $rItem['total'] }}</span>
                                <span class="text-[11px] opacity-75">(Laptop: {{ $rItem['laptop'] }}, Desktop: {{ $rItem['desktop'] }})</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- ══════════════════════════════
         Software overview
    ══════════════════════════════ --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold">{{ __('Software overview') }}</h2>
            <span class="text-sm text-gray-500">{{ __('Software / Licenses') }}</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

            <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <p class="text-sm text-gray-500">{{ __('Total licenses') }}</p>
                <p class="text-2xl font-bold">{{ $softwareStats['total'] ?? 0 }}</p>
            </div>

            <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <p class="text-sm text-gray-500 mb-3">{{ __('By license type') }}</p>
                @php
                    $licenseData = $softwareStats['by_license_type'] ?? [];
                    $licenseMax  = $licenseData ? (int) max(array_values($licenseData)) : 0;
                @endphp
                @if($licenseData)
                    <div class="space-y-3">
                        @foreach($licenseData as $type => $qty)
                            @php $fillW = $licenseMax > 0 ? max(20, (int) round(($qty / $licenseMax) * 1000)) : 0; @endphp
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-gray-600 dark:text-gray-400">{{ $type ?: __('Unknown') }}</span>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $qty }}</span>
                                </div>
                                <svg viewBox="0 0 1000 8" class="bar-svg" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                                    <rect x="0" y="0" width="1000" height="8" fill="#e5e7eb"/>
                                    <rect x="0" y="0" width="{{ $fillW }}" height="8" fill="#10b981"/>
                                </svg>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">{{ __('No data.') }}</p>
                @endif
            </div>

            <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <p class="text-sm text-gray-500 mb-3">{{ __('Top departments (software assigned)') }}</p>
                @php
                    $swDeptData = $softwareStats['by_department'] ?? [];
                    $swDeptMax  = $swDeptData ? (int) max(array_values($swDeptData)) : 0;
                @endphp
                @if($swDeptData)
                    <div class="space-y-3">
                        @foreach($swDeptData as $dept => $qty)
                            @php $fillW = $swDeptMax > 0 ? max(20, (int) round(($qty / $swDeptMax) * 1000)) : 0; @endphp
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-gray-600 dark:text-gray-400">{{ $dept ?: __('N/A') }}</span>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $qty }}</span>
                                </div>
                                <svg viewBox="0 0 1000 8" class="bar-svg" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                                    <rect x="0" y="0" width="1000" height="8" fill="#e5e7eb"/>
                                    <rect x="0" y="0" width="{{ $fillW }}" height="8" fill="#10b981"/>
                                </svg>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">{{ __('No assignments.') }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════
         Consumables overview
    ══════════════════════════════ --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold">{{ __('Consumables overview') }}</h2>
            <span class="text-sm text-gray-500">
                {{ __('Consumables Management') }} &mdash; {{ __('period:') }}
                <strong>{{ $consumableStats['period_label'] ?? '-' }}</strong>
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <p class="text-sm text-gray-500">{{ __('Total received (period)') }}</p>
                <p class="text-2xl font-bold">{{ $consumableStats['total_in'] ?? 0 }} {{ __('units') }}</p>
            </div>
            <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <p class="text-sm text-gray-500">{{ __('Total issued (period)') }}</p>
                <p class="text-2xl font-bold">{{ $consumableStats['total_out'] ?? 0 }} {{ __('units') }}</p>
            </div>
            <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <p class="text-sm text-gray-500">{{ __('Current stock (all time)') }}</p>
                <p class="text-2xl font-bold">{{ $consumableStats['current_stock'] ?? 0 }} {{ __('units') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-4">

            <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <p class="text-sm text-gray-500 mb-3">{{ __('Top departments by consumable usage (period)') }}</p>
                @php
                    $usageData = $consumableStats['usage_by_department'] ?? [];
                    $usageMax  = $usageData ? (int) max(array_values($usageData)) : 0;
                @endphp
                @if($usageData)
                    <div class="space-y-3">
                        @foreach($usageData as $dept => $qty)
                            @php $fillW = $usageMax > 0 ? max(20, (int) round(($qty / $usageMax) * 1000)) : 0; @endphp
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-gray-600 dark:text-gray-400">{{ $dept ?: __('N/A') }}</span>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $qty }} {{ __('units') }}</span>
                                </div>
                                <svg viewBox="0 0 1000 8" class="bar-svg" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                                    <rect x="0" y="0" width="1000" height="8" fill="#e5e7eb"/>
                                    <rect x="0" y="0" width="{{ $fillW }}" height="8" fill="#f97316"/>
                                </svg>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">{{ __('No outbound records for this period.') }}</p>
                @endif
            </div>

            {{-- Monthly bar chart (SVG) --}}
            <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <p class="text-sm text-gray-500 mb-3">{{ __('Monthly comparison (year view)') }}</p>
                @php
                    $rows       = $consumableStats['monthly_breakdown'] ?? [];
                    $maxClosing = $rows ? (int) max(array_column($rows, 'closing')) : 0;
                    $vbW  = 360; $vbH = 130; $bArea = 100;
                    $count = count($rows);
                    $gap   = 2;
                    $barW  = $count > 0 ? max(3, (int) floor(($vbW - ($count + 1) * $gap) / $count)) : 10;
                @endphp
                @if($rows && $maxClosing > 0)
                    <svg viewBox="0 0 {{ $vbW }} {{ $vbH }}" xmlns="http://www.w3.org/2000/svg"
                         style="width:100%;height:auto;display:block;" preserveAspectRatio="xMidYMid meet">
                        @foreach([25,50,75] as $g)
                            <line x1="0" y1="{{ $bArea-$g }}" x2="{{ $vbW }}" y2="{{ $bArea-$g }}" stroke="#f3f4f6" stroke-width="0.5"/>
                        @endforeach
                        <line x1="0" y1="{{ $bArea }}" x2="{{ $vbW }}" y2="{{ $bArea }}" stroke="#e5e7eb" stroke-width="1"/>
                        @foreach($rows as $i => $row)
                            @php
                                $barH = (int) max(2, round(($row['closing'] / $maxClosing) * $bArea));
                                $barY = $bArea - $barH;
                                $barX = $gap + $i * ($barW + $gap);
                                $cx2  = $barX + (int) round($barW / 2);
                                $lbl  = explode('/', $row['label'])[0] ?? sprintf('%02d', $i+1);
                            @endphp
                            <g>
                                <title>{{ $row['label'] }}: {{ $row['closing'] }} {{ __('units') }}</title>
                                <rect x="{{ $barX }}" y="{{ $barY }}" width="{{ $barW }}" height="{{ $barH }}" rx="2" fill="#6366f1"/>
                                <text x="{{ $cx2 }}" y="{{ $vbH-2 }}" text-anchor="middle" font-size="9" fill="#9ca3af">{{ $lbl }}</text>
                            </g>
                        @endforeach
                    </svg>
                    <p class="text-xs text-gray-400 mt-1">{{ __('Closing stock by month. Hover a bar to see details.') }}</p>
                @elseif($rows)
                    <p class="text-sm text-gray-500">{{ __('All closing stock values are 0 for this period.') }}</p>
                @else
                    <p class="text-sm text-gray-500">{{ __('Switch period to "Year" and select a year to see month-by-month comparison.') }}</p>
                @endif
            </div>

        </div>
</div>
</x-filament-panels::page>