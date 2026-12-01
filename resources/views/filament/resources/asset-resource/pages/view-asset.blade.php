@php
    if (!function_exists('displayText')) {
        function displayText($value, $placeholder = null)
        {
            $placeholder = $placeholder ?? __('Not Available');
            return !empty($value) ? $value : $placeholder;
        }
    }
@endphp

<x-filament::page>
    <div class="border border-blue-100 shadow-lg bg-gradient-to-r from-blue-500 via-blue-400 to-blue-500 rounded-xl">
        <div class="w-full px-4 py-8 md:px-8">
            <div class="flex items-start justify-between w-full">
                <div class="w-full space-y-1">
                    <div class="flex items-center space-x-3">
                        <h1 class="text-3xl font-bold text-white">
                            {{ displayText($record->asset, __('Untitled Asset')) }}
                        </h1>
                        @if ($record->Asset_Code)
                            <span class="px-3 py-1 text-sm font-mono font-bold text-blue-900 bg-blue-100 rounded-full shadow-sm">
                                {{ $record->Asset_Code }}
                            </span>
                        @endif
                    </div>
                    <div class="flex items-start justify-between">
                        <p class="flex items-center text-blue-100">
                            {{ ucfirst(displayText($record->asset_type, __('Unspecified Type'))) }}
                        </p>
                        @php
                            $isActive = $record->assetStatus?->asset_status === 'Active';
                        @endphp
                        <div
                            class="flex items-center px-4 py-2 rounded-full {{ $isActive ? 'bg-green-700/60 text-green-100' : 'bg-red-700/60 text-red-100' }}">
                            <span
                                class="h-2.5 w-2.5 rounded-full {{ $isActive ? 'bg-green-400' : 'bg-red-400' }} mr-2"></span>
                            {{ displayText(__($record->assetStatus?->asset_status), __('Unknown Status')) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="px-4 py-4 border-t md:px-8 border-white/20">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-5">
                <!-- Quick Stats -->
                @php
                    $activeAssignment = $record->currentAssignment;
                    $assignedHolder = $activeAssignment?->user
                        ? trim($activeAssignment->user->name . ($activeAssignment->user->manv ? ' (' . $activeAssignment->user->manv . ')' : ''))
                        : ($activeAssignment?->display_holder
                            ?: (trim(implode(' — ', array_filter([$record->area, $record->department]))) ?: __('In Stock')));

                    $quickStats = [
                        [
                            'icon' => 'user',
                            'label' => __('Assigned To'),
                            'value' => $assignedHolder,
                        ],
                        [
                            'icon' => 'map-pin',
                            'label' => __('Factory / Location'),
                            'value' => $record->factory?->name ?? __('Unassigned Factory'),
                        ],
                        [
                            'icon' => 'building-office',
                            'label' => 'Cost Code',
                            'value' => $record->costCode?->name ?? __('Not Available'),
                        ],
                        [
                            'icon' => 'calendar',
                            'label' => 'Acquired',
                            'value' => $record->lifecycle?->acquisition_date
                                ? \Carbon\Carbon::parse($record->lifecycle->acquisition_date)->format('M d, Y')
                                : null,
                        ],
                        [
                            'icon' => 'currency-dollar',
                            'label' => 'Cost',
                            'value' => $record->purchases?->first()?->purchase_order_amount
                            ? number_format($record->purchases[0]->purchase_order_amount, 0, ',', '.') . ' VND'
                            : null,
                        ],

                    ];
                @endphp

                @foreach ($quickStats as $stat)
                    <div class="flex items-center space-x-3">
                        <div class="p-2 rounded-lg bg-white/30">
                            <x-dynamic-component :component="'heroicon-o-' . $stat['icon']" class="w-5 h-5 text-white" />
                        </div>
                        <div>
                            <p class="text-xs text-blue-100">{{ $stat['label'] }}</p>
                            <p class="text-sm font-semibold text-white">
                                {{ displayText($stat['value']) }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="space-y-6">
            @if ($record->asset_type === 'software')
                <div class="overflow-hidden bg-white border border-blue-100 shadow-sm rounded-xl">
                    <div class="px-6 py-4 bg-gradient-to-r from-blue-500 via-blue-400 to-blue-500">
                        <h2 class="flex items-center text-lg font-semibold text-white">
                            <x-heroicon-o-code-bracket class="w-5 h-5 mr-2 text-white" />
                            {{ __('Software Details') }}
                        </h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div class="flex flex-col">
                                <span class="text-sm font-medium text-blue-400">{{ __('Type') }}</span>
                                <div
                                    class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->software?->softwareType?->software_type) }}
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div class="pt-4 border-t border-gray-100">
                                <span class="text-sm font-medium text-blue-400">{{ __('Version') }}</span>
                                <div
                                    class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->software?->version) }}
                                </div>
                            </div>
                            <div class="pt-4 border-t border-gray-100">
                                <span class="text-sm font-medium text-blue-400">{{ __('Asset Code') }}</span>
                                <div
                                    class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->Asset_Code, __('No Asset Code')) }}
                                </div>
                            </div>
                            <div class="pt-4 border-t border-gray-100">
                                <span class="text-sm font-medium text-blue-400">{{ __('License Key') }}</span>
                                <div
                                    class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->software?->license_key, __('No License Key Available')) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @elseif ($record->asset_type === 'hardware')
                <div class="overflow-hidden bg-white border border-blue-100 shadow-sm rounded-xl">
                    <div class="px-6 py-4 bg-gradient-to-r from-blue-500 via-blue-400 to-blue-500">
                        <h2 class="flex items-center text-lg font-semibold text-white">
                            <x-heroicon-o-computer-desktop class="w-5 h-5 mr-2 text-white" />
                            {{ __('Hardware Details') }}
                        </h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                            <div class="flex flex-col">
                                <span class="text-sm font-medium text-blue-400">{{ __('Hardware Type') }}</span>
                                <div
                                    class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->hardware?->hardwareType?->hardware_type) }}
                                </div>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-sm font-medium text-blue-400">{{ __('IS Code') }}</span>
                                <div
                                    class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->hardware?->IS_Code) }}
                                </div>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-sm font-medium text-blue-400">{{ __('Asset Code') }}</span>
                                <div
                                    class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->Asset_Code) }}
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <!-- Configuration -->
                            <div class="flex flex-col">
                                <span class="text-sm font-medium text-blue-400">{{ __('specifications') }}</span>
                                <div class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->hardware?->specifications) }}
                                </div>
                            </div>

                            <!-- Remarks -->
                            <div class="flex flex-col">
                                <span class="text-sm font-medium text-blue-400">{{ __('remarks') }}</span>
                                <div class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->remarks) }}
                                </div>
                            </div>

                            <div class="flex flex-col">
                                <span class="text-sm font-medium text-blue-400">{{ __('Warranty Expiration Date') }}</span>
                                <div
                                    class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->hardware?->warranty_expiration) }}
                                </div>
                            </div>
                        </div>

                        <!-- Cấu hình Máy tính Chi tiết (CPU, RAM, Ổ cứng, GPU, OS) -->
                        @if ($record->hardware?->cpu || $record->hardware?->ram || $record->hardware?->storage_capacity || $record->hardware?->storage_type || $record->hardware?->gpu || $record->hardware?->os)
                            <div class="pt-4 mt-4 border-t border-gray-100">
                                <span class="flex items-center mb-3 text-sm font-bold text-blue-900">
                                    <x-heroicon-o-cpu-chip class="w-4 h-4 mr-1.5 text-blue-500" />
                                    {{ __('Computer Specs (CPU, RAM, Storage, OS)') }}
                                </span>
                                <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
                                    @if ($record->hardware->cpu)
                                        <div class="p-3 font-mono text-sm text-blue-900 border border-blue-100 rounded-lg bg-blue-50/80">
                                            <span class="block text-xs font-semibold text-blue-500 uppercase">CPU</span>
                                            {{ $record->hardware->cpu }}
                                        </div>
                                    @endif
                                    @if ($record->hardware->ram)
                                        <div class="p-3 font-mono text-sm text-blue-900 border border-blue-100 rounded-lg bg-blue-50/80">
                                            <span class="block text-xs font-semibold text-blue-500 uppercase">RAM</span>
                                            {{ is_numeric(trim($record->hardware->ram)) ? (trim($record->hardware->ram) . 'GB') : $record->hardware->ram }}
                                        </div>
                                    @endif
                                    @php
                                        $formatStorageUnit = function ($val) {
                                            if ($val === null || $val === '') return null;
                                            $val = trim($val);
                                            if (is_numeric($val)) {
                                                $num = (float)$val;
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
                                    @endphp
                                    @if ($record->hardware->storage_type)
                                        <div class="p-3 font-mono text-sm text-blue-900 border border-blue-100 rounded-lg bg-blue-50/80">
                                            <span class="block text-xs font-semibold text-blue-500 uppercase">{{ __('Storage SSD') }}</span>
                                            {{ $formatStorageUnit($record->hardware->storage_type) }}
                                        </div>
                                    @endif
                                    @if ($record->hardware->storage_capacity)
                                        <div class="p-3 font-mono text-sm text-blue-900 border border-blue-100 rounded-lg bg-blue-50/80">
                                            <span class="block text-xs font-semibold text-blue-500 uppercase">{{ __('Storage HDD') }}</span>
                                            {{ $formatStorageUnit($record->hardware->storage_capacity) }}
                                        </div>
                                    @endif
                                    @if ($record->hardware->gpu)
                                        <div class="p-3 font-mono text-sm text-blue-900 border border-blue-100 rounded-lg bg-blue-50/80">
                                            <span class="block text-xs font-semibold text-blue-500 uppercase">GPU / VGA</span>
                                            {{ $record->hardware->gpu }}
                                        </div>
                                    @endif
                                    @if ($record->hardware->os)
                                        <div class="p-3 font-mono text-sm text-blue-900 border border-blue-100 rounded-lg bg-blue-50/80">
                                            <span class="block text-xs font-semibold text-blue-500 uppercase">{{ __('Operating System') }}</span>
                                            {{ $record->hardware->os }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @elseif ($record->asset_type === 'peripherals')
                <div class="overflow-hidden bg-white border border-blue-100 shadow-sm rounded-xl">
                    <div class="px-6 py-4 bg-gradient-to-r from-blue-500 via-blue-400 to-blue-500">
                        <h2 class="flex items-center text-lg font-semibold text-white">
                            <x-heroicon-o-device-tablet class="w-5 h-5 mr-2 text-white" />
                            {{ __('Peripherals Details') }}
                        </h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                            <div class="flex flex-col">
                                <span class="text-sm font-medium text-blue-400">{{ __('Peripheral Type') }}</span>
                                <div
                                    class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->peripherals?->peripheralsType?->peripherals_type) }}
                                </div>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-sm font-medium text-blue-400">{{ __('Configuration') }}</span>
                                <div
                                    class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->peripherals?->specifications) }}
                                </div>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-sm font-medium text-blue-400">{{ __('Asset Code') }}</span>
                                <div
                                    class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                    {{ displayText($record->Asset_Code) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Purchase Details -->
            @php
                $purchase = $record->purchases?->first();
            @endphp
            <div class="overflow-hidden bg-white border border-blue-100 shadow-sm rounded-xl">
                <div class="px-6 py-4 bg-gradient-to-r from-blue-500 via-blue-400 to-blue-500">
                    <h2 class="flex items-center text-lg font-semibold text-white">
                        <x-heroicon-o-shopping-cart class="w-5 h-5 mr-2 text-white" />
                        {{ __('Purchase Details') }}
                    </h2>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-2 gap-6">
                        <div class="flex flex-col space-y-1">
                            <span class="text-sm font-medium text-blue-400">{{ __('Purchase Order Number') }}</span>
                            <span
                                class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                {{ displayText($purchase?->purchase_order_no, __('No PO#')) }}
                            </span>
                        </div>
                        <div class="flex flex-col space-y-1">
                            <span class="text-sm font-medium text-blue-400">{{ __('Sales Invoice Number') }}</span>
                            <span
                                class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                {{ displayText($purchase?->sales_invoice_no, __('No SI#')) }}
                            </span>
                        </div>
                    </div>
                    <div class="p-4 mt-6 border border-blue-100 rounded-lg bg-blue-50">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-blue-400">{{ __('Purchase Date') }}</p>
                                <p class="font-mono text-blue-900">
                                    {{ $purchase?->purchase_order_date
                                        ? \Carbon\Carbon::parse($purchase->purchase_order_date)->format('M d, Y')
                                        : __('Date not set') }}
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-medium text-blue-400">Amount</p>
                                <p class="font-mono text-2xl font-bold text-blue-600">
                                {{ $purchase?->purchase_order_amount
                                    ? number_format($purchase->purchase_order_amount, 0, ',', '.') . ' VND'
                                    : __('Not specified') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <!-- Vendor Information -->
            @php
                $vendor = $record->purchases?->first()?->vendor;
            @endphp
            <div class="overflow-hidden bg-white border border-blue-100 shadow-sm rounded-xl">
                <div class="px-6 py-4 bg-gradient-to-r from-blue-500 via-blue-400 to-blue-500">
                    <h2 class="flex items-center text-lg font-semibold text-white">
                        <x-heroicon-o-building-office class="w-5 h-5 mr-2 text-white" />
                        {{ __('Vendor Information') }}
                    </h2>
                </div>
                <div class="p-6">
                    <div class="flex items-center mb-6 space-x-4">
                        <div class="flex items-center justify-center w-12 h-12 bg-blue-100 rounded-lg">
                            <x-heroicon-o-building-office class="w-6 h-6 text-blue-500" />
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-blue-900">
                                {{ displayText($vendor?->name, __('Vendor Not Available')) }}
                            </h3>
                            <p class="text-blue-500">
                                {{ displayText($vendor?->contact_person, __('No Contact Person')) }}
                            </p>
                        </div>
                    </div>

                    @if ($vendor)
                        <div class="space-y-4">
                            <div class="p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg bg-blue-50">
                                <div class="flex items-start space-x-3">
                                    <x-heroicon-o-map-pin class="w-5 h-5 mt-1 text-blue-400" />
                                    <div>
                                        <p class="text-blue-900">{{ displayText($vendor->address_1) }}</p>
                                        {{-- @if ($vendor->address_2 && $vendor->address_2 !== 'N/A')
                                            <p class="text-blue-900">{{ $vendor->address_2 }}</p>
                                        @endif --}}
                                        <p class="text-blue-900">{{ displayText($vendor->city) }}</p>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="grid grid-cols-1 gap-4 p-3 mt-2 font-mono text-blue-800 border border-blue-100 rounded-lg md:grid-cols-2 bg-blue-50">
                                @if ($vendor->tel_no_1)
                                    <a href="tel:{{ $vendor->tel_no_1 }}"
                                        class="flex items-center p-3 bg-white border border-blue-100 rounded-lg hover:bg-blue-50">
                                        <x-heroicon-o-phone class="w-5 h-5 mr-3 text-blue-400" />
                                        <span class="text-blue-900">{{ $vendor->tel_no_1 }}</span>
                                    </a>
                                @endif

                                @if ($vendor->tel_no_2)
                                    <a href="tel:{{ $vendor->tel_no_2 }}"
                                        class="flex items-center p-3 bg-white border border-blue-100 rounded-lg hover:bg-blue-50">
                                        <x-heroicon-o-phone class="w-5 h-5 mr-3 text-blue-400" />
                                        <span class="text-blue-900">{{ $vendor->tel_no_2 }}</span>
                                    </a>
                                @endif

                                @if ($vendor->mobile_number)
                                    <a href="tel:{{ $vendor->mobile_number }}"
                                        class="flex items-center p-3 bg-white border border-blue-100 rounded-lg hover:bg-blue-50">
                                        <x-heroicon-o-device-phone-mobile
                                            class="w-5 h-5 mr-3 font-mono text-blue-400" />
                                        <span class="text-blue-900">{{ $vendor->mobile_number }}</span>
                                    </a>
                                @endif

                                @if ($vendor->email)
                                    <a href="mailto:{{ $vendor->email }}" target="_blank"
                                        class="flex items-center p-3 bg-white border border-blue-100 rounded-lg hover:bg-blue-50">
                                        <x-heroicon-o-envelope class="w-5 h-5 mr-3 font-mono text-blue-400" />
                                        <span class="text-blue-600">{{ $vendor->email }}</span>
                                    </a>
                                @endif
                            </div>

                            @if ($vendor->url)
                                <a href="{{ Str::startsWith($vendor->url, ['http://', 'https://']) ? $vendor->url : 'https://' . $vendor->url }}"
                                    target="_blank"
                                    class="flex items-center justify-center w-full p-3 transition-colors rounded-lg bg-blue-50 hover:bg-blue-100">
                                    <x-heroicon-o-globe-alt class="w-5 h-5 mr-2 text-blue-400" />
                                    <span class="font-mono text-blue-600">{{ __('Visit Website') }}</span>
                                </a>
                            @endif
                        </div>
                    @else
                        <div class="p-4 text-center rounded-lg bg-blue-50">
                            <p class="text-blue-600">{{ __('No vendor information available') }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Lifecycle Information -->
            <div class="overflow-hidden bg-white border border-blue-100 shadow-sm rounded-xl">
                <div class="px-6 py-4 bg-gradient-to-r from-blue-500 via-blue-400 to-blue-500">
                    <h2 class="flex items-center text-lg font-semibold text-white">
                        <x-heroicon-o-clock class="w-5 h-5 mr-2 text-white" />
                        {{ __('Lifecycle Information') }}
                    </h2>
                </div>
                <div class="p-6">
                    <div class="flex flex-col gap-4 sm:flex-row">
                        <div class="flex-1 p-4 rounded-lg bg-blue-50">
                            <div class="flex items-center space-x-3">
                                <div class="p-2 bg-green-200 rounded-lg">
                                    <x-heroicon-o-calendar class="w-5 h-5 text-blue-500" />
                                </div>
                                <div>
                                    <p class="text-sm text-blue-400">{{ __('Acquired') }}</p>
                                    <p class="font-mono text-lg font-semibold text-blue-900">
                                        {{ $record->lifecycle?->acquisition_date
                                            ? \Carbon\Carbon::parse($record->lifecycle->acquisition_date)->format('M d, Y')
                                            : __('Not set') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="flex-1 p-4 rounded-lg bg-blue-50">
                            <div class="flex items-center space-x-3">
                                <div class="p-2 bg-red-100 rounded-lg">
                                    <x-heroicon-o-calendar class="w-5 h-5 text-blue-500" />
                                </div>
                                <div>
                                    <p class="text-sm text-blue-400">{{ __('Retirement') }}</p>
                                    <p class="font-mono text-lg font-semibold text-blue-900">
                                        {{ $record->lifecycle?->retirement_date
                                            ? \Carbon\Carbon::parse($record->lifecycle->retirement_date)->format('M d, Y')
                                            : __('Not set') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Lịch sử chuyển giao (Transfer / Assignment History) -->
    @php
        $assignments = $record->assignments()->with(['user', 'status'])->orderByDesc('start_date')->get();
        $handovers = $record->handovers()->with(['user', 'admin', 'approvalRequest.currentStep'])->orderByDesc('created_at')->get();
    @endphp
    <div class="mt-6">
        <div class="overflow-hidden bg-white border border-blue-100 shadow-sm rounded-xl">
            <div class="px-6 py-4 bg-gradient-to-r from-blue-500 via-blue-400 to-blue-500">
                <h2 class="flex items-center text-lg font-semibold text-white">
                    {{ __('Asset Transfer History') }}
                </h2>
                <p class="mt-1 text-sm text-blue-100">{{ __('Asset Assignment / Transfer History Over Time') }}</p>
            </div>
            <div class="p-6">
                @if ($assignments->isEmpty())
                    <div class="py-8 text-center rounded-lg bg-blue-50">
                        <x-heroicon-o-document-text class="w-12 h-12 mx-auto text-blue-300" />
                        <p class="mt-2 text-blue-600">{{ __('No transfer history.') }}</p>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach ($assignments as $index => $assignment)
                            <div class="flex flex-col gap-3 p-4 border border-blue-100 rounded-xl bg-blue-50/50 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-start gap-3">
                                    <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-200 text-blue-700 shrink-0">
                                        <span class="text-sm font-bold">{{ $index + 1 }}</span>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-blue-900">
                                            {{ $assignment->user ? ($assignment->user->manv . ' - ' . $assignment->user->name) : ($assignment->display_holder ?? __('In Stock')) }}
                                        </p>
                                        @php
                                            $histDept = $assignment->display_department;
                                        @endphp
                                        @if ($histDept && ($assignment->user || $histDept !== $assignment->display_holder))
                                            <p class="text-sm text-blue-600">{{ $histDept }}</p>
                                        @endif
                                        <p class="mt-1 text-xs text-blue-500">
                                            {{ __('From') }} {{ $assignment->start_date ? \Carbon\Carbon::parse($assignment->start_date)->format('d/m/Y') : '—' }}
                                            @if ($assignment->end_date)
                                                → {{ \Carbon\Carbon::parse($assignment->end_date)->format('d/m/Y') }}
                                            @else
                                                <span class="text-green-600">(🟢 {{ __('Assigned') }})</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <div class="shrink-0">
                                    @php
                                        $status = $assignment->status->assignment_status ?? 'N/A';
                                        $badgeClass = match (strtolower($status)) {
                                            'active' => 'bg-green-100 text-green-800',
                                            'inactive' => 'bg-gray-100 text-gray-700',
                                            'in transfer', 'transferred' => 'bg-blue-100 text-blue-800',
                                            default => 'bg-blue-100 text-blue-800',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full {{ $badgeClass }}">
                                        {{ __($status) }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Lịch sử biên bản bàn giao -->
    <div class="mt-6">
        <div class="overflow-hidden bg-white border border-emerald-100 shadow-sm rounded-xl">
            <div class="px-6 py-4 bg-gradient-to-r from-emerald-600 via-emerald-500 to-emerald-600">
                <h2 class="flex items-center text-lg font-semibold text-white">
                    {{ __('Handover Protocol History') }}
                </h2>
                <p class="mt-1 text-sm text-emerald-100">{{ __('Official handover documents linked to this asset') }}</p>
            </div>
            <div class="p-6">
                @if ($handovers->isEmpty())
                    <div class="py-8 text-center rounded-lg bg-emerald-50">
                        <x-heroicon-o-document-check class="w-12 h-12 mx-auto text-emerald-300" />
                        <p class="mt-2 text-emerald-700">{{ __('No handover protocols yet.') }}</p>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach ($handovers as $handover)
                            @php
                                $approval = $handover->approvalRequest;
                                $approvalLabel = match ($approval?->status) {
                                    'approved' => __('Completed'),
                                    'rejected' => __('Rejected'),
                                    default => __($approval?->currentStep?->name ?? __('Pending')),
                                };
                            @endphp
                            <div class="flex flex-col gap-3 p-4 border border-emerald-100 rounded-xl bg-emerald-50/50 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-semibold text-emerald-900">
                                        #{{ $handover->id }} · {{ __($handover->type) }}
                                    </p>
                                    <p class="mt-1 text-sm text-emerald-700">
                                        {{ $handover->getDisplayTransferorName() }}
                                        →
                                        {{ $handover->getDisplayRecipientName() }}
                                    </p>
                                    <p class="mt-1 text-xs text-emerald-600">
                                        {{ $handover->created_at?->format('d/m/Y H:i') }}
                                        · {{ \Illuminate\Support\Str::limit($handover->condition_notes, 60) }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full bg-emerald-100 text-emerald-800">
                                        {{ $approvalLabel }}
                                    </span>
                                    <a href="{{ route('handovers.preview', $handover) }}"
                                       target="_blank"
                                       class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-white rounded-lg bg-emerald-600 hover:bg-emerald-700">
                                        {{ __('View') }}
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Lịch sử Nâng cấp & Bảo trì (Upgrade & Maintenance History) -->
    @php
        $supportTickets = $record->supportTickets()->with(['upgradeDetails', 'user', 'assignedTo'])->latest()->get();
    @endphp
    <div class="mt-6">
        <div class="overflow-hidden bg-white border border-purple-100 shadow-sm rounded-xl">
            <div class="px-6 py-4 bg-gradient-to-r from-purple-600 via-purple-500 to-purple-600">
                <h2 class="flex items-center text-lg font-semibold text-white">
                    <x-heroicon-o-arrow-up-circle class="w-5 h-5 mr-2 text-white" />
                    {{ __('Hardware Upgrade & Maintenance History') }}
                </h2>
                <p class="mt-1 text-sm text-purple-100">{{ __('Record of hardware upgrades and maintenance history for this asset') }}</p>
            </div>
            <div class="p-6">
                @if ($supportTickets->isEmpty())
                    <div class="py-8 text-center rounded-lg bg-purple-50">
                        <x-heroicon-o-wrench-screwdriver class="w-12 h-12 mx-auto text-purple-300" />
                        <p class="mt-2 text-purple-700">{{ __('No upgrade or maintenance history for this asset.') }}</p>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach ($supportTickets as $ticket)
                            @php
                                $isUpgrade = $ticket->type === 'upgrade';
                                $isMaintenance = $ticket->type === 'maintenance';
                                $cardBg = $isUpgrade ? 'bg-purple-50/50 border-purple-100' : ($isMaintenance ? 'bg-amber-50/50 border-amber-100' : 'bg-blue-50/50 border-blue-100');
                                $badgeBg = $isUpgrade ? 'bg-purple-100 text-purple-800' : ($isMaintenance ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800');
                                $typeTitle = $isUpgrade ? __('Hardware Upgrade') : ($isMaintenance ? __('Routine Maintenance') : __('Support Request'));
                            @endphp
                            <div class="p-4 border rounded-xl {{ $cardBg }}">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex items-center space-x-2">
                                        <span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full {{ $badgeBg }}">
                                            {{ $typeTitle }}
                                        </span>
                                        <span class="text-xs font-mono text-gray-500">
                                            {{ __('Ticket') }} #{{ $ticket->id }} · {{ $ticket->created_at?->format('d/m/Y H:i') }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        {{ __('Performed / Requested By:') }} <strong>{{ $ticket->assignedTo?->name ?: ($ticket->user?->name ?: __('System')) }}</strong>
                                    </div>
                                </div>

                                <p class="mt-2 text-sm font-medium text-gray-800">
                                    {{ $ticket->issue_description }}
                                </p>

                                @if ($isUpgrade && $ticket->upgradeDetails->isNotEmpty())
                                    <div class="p-3 mt-3 rounded-lg bg-white/80 border border-purple-100/80 space-y-1.5">
                                        <p class="text-xs font-bold text-purple-900 uppercase tracking-wider">{{ __('Upgraded Component Details:') }}</p>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                            @foreach ($ticket->upgradeDetails as $detail)
                                                @php
                                                    $compName = match($detail->component) {
                                                        'ram' => 'RAM',
                                                        'cpu' => 'CPU',
                                                        'storage_type' => __('Storage SSD'),
                                                        'storage_capacity' => __('Storage HDD'),
                                                        'gpu' => 'VGA / GPU',
                                                        'os' => __('Operating System'),
                                                        default => strtoupper($detail->component),
                                                    };
                                                @endphp
                                                <div class="flex items-center justify-between p-2 rounded bg-purple-50">
                                                    <span class="font-semibold text-purple-900">{{ $compName }}:</span>
                                                    <span class="font-mono text-gray-700">
                                                        <span class="line-through text-gray-400 mr-1">{{ $detail->current_value ?: __('Not Set') }}</span>
                                                        ➜
                                                        <span class="font-bold text-purple-700 ml-1">{{ $detail->approved_value ?: $detail->requested_value }}</span>
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if ($isMaintenance && $ticket->scheduled_date)
                                    <div class="mt-2 text-xs text-amber-800">
                                        📅 {{ __('Scheduled Maintenance Date:') }} <strong>{{ \Carbon\Carbon::parse($ticket->scheduled_date)->format('d/m/Y') }}</strong>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <x-filament::tabs>
        <!-- Lịch sử chuyển giao / Assignments Tab -->
        <x-filament::tabs.item :active="$activeTab === 'assignments'" wire:click="$set('activeTab', 'assignments')">
            <x-slot name="icon">
                <x-heroicon-o-document class="w-4 h-4" />
            </x-slot>
            {{ __('Assignment Records') }}
        </x-filament::tabs.item>

        <x-filament::tabs.item :active="$activeTab === 'handovers'" wire:click="$set('activeTab', 'handovers')">
            <x-slot name="icon">
                <x-heroicon-o-document-check class="w-4 h-4" />
            </x-slot>
            {{ __('Handover Protocols') }}
        </x-filament::tabs.item>

        {{-- @if ($record->asset_type === 'software')
            <!-- Installed On Hardware Tab -->
            <x-filament::tabs.item :active="$activeTab === 'installed on hardware'" wire:click="$set('activeTab', 'installed on hardware')">
                <x-slot name="icon">
                    <x-heroicon-o-cpu-chip class="w-4 h-4" />
                </x-slot>
                Installed On Hardware
            </x-filament::tabs.item>
        @elseif ($record->asset_type === 'hardware')
            <!-- Installed Software Tab -->
            <x-filament::tabs.item :active="$activeTab === 'installed software'" wire:click="$set('activeTab', 'installed software')">
                <x-slot name="icon">
                    <x-heroicon-o-cpu-chip class="w-4 h-4" />
                </x-slot>
                Installed Software
            </x-filament::tabs.item>
        @endif --}}

    </x-filament::tabs>

    <div>
        @if ($activeTab === 'assignments')
            @livewire(App\Filament\Resources\AssetResource\RelationManagers\AssignmentsRelationManager::class, [
                'ownerRecord' => $record,
                'pageClass' => get_class($this),
            ])
        @elseif ($activeTab === 'handovers')
            @livewire(App\Filament\Resources\AssetResource\RelationManagers\HandoversRelationManager::class, [
                'ownerRecord' => $record,
                'pageClass' => get_class($this),
            ])
        {{-- @elseif ($activeTab === 'installed software' && $record->asset_type === 'hardware')
            @livewire(App\Filament\Resources\AssetResource\RelationManagers\SoftwareRelationmanager::class, [
                'ownerRecord' => $record,
                'pageClass' => get_class($this),
            ])
        @elseif ($activeTab === 'installed on hardware' && $record->asset_type === 'software')
            @livewire(App\Filament\Resources\AssetResource\RelationManagers\HardwareRelationmanager::class, [
                'ownerRecord' => $record,
                'pageClass' => get_class($this),
            ]) --}}
        @endif
    </div>
</x-filament::page>
