<div class="space-y-6">
    <!-- Analytics Section -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <x-filament::card>
            <x-slot name="heading">{{ __('Top Departments by Usage Quantity (All time)') }}</x-slot>
            <div class="space-y-4">
                @foreach($topDepartments as $dept)
                    <div class="flex items-center justify-between">
                        <span class="font-medium text-gray-700 dark:text-gray-300">{{ $dept['department'] ?: __('N/A') }}</span>
                        <span class="text-sm font-semibold text-blue-600">{{ number_format($dept['total_qty'], 0) }} {{ __('units') }}</span>
                    </div>
                @endforeach
            </div>
        </x-filament::card>

        <x-filament::card>
            <x-slot name="heading">{{ __('Fast Moving Items (Most Frequent)') }}</x-slot>
            <div class="space-y-4">
                @foreach($fastMovingItems as $item)
                    <div class="flex items-center justify-between">
                        <div class="flex flex-col">
                            <span class="font-medium text-gray-700 dark:text-gray-300">{{ $item['material_name'] }}</span>
                            <span class="text-xs text-gray-500">{{ $item['material_code'] }}</span>
                        </div>
                        <div class="flex flex-col items-end">
                            <span class="text-sm font-semibold text-green-600">{{ $item['total_qty'] }} {{ __('units') }}</span>
                            <span class="text-xs text-gray-400">{{ $item['frequency'] }} {{ __('times') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::card>
    </div>

    <!-- Form Filter -->
    <x-filament::card>
        {{ $this->form }}
    </x-filament::card>

    <!-- Report Table -->
    @if($reportData)
        <div class="space-y-8">
            @php
                $totalQty = 0;
            @endphp

            @foreach($reportData as $dept => $data)
                @php
                    $deptQty = array_sum(array_column($data['items'], 'quantity'));
                    $totalQty += $deptQty;
                @endphp

                <x-filament::section :heading="$dept" collapsible>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="bg-gray-100 border-b dark:bg-gray-800">
                                    <th class="px-6 py-3 text-left font-semibold">{{ __('Peripheral Type') }}</th>
                                    <th class="px-6 py-3 text-right font-semibold">{{ __('Quantity') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($data['items'] as $type => $item)
                                    <tr class="border-b hover:bg-gray-50 dark:hover:bg-gray-800">
                                        <td class="px-6 py-3">{{ __($type) }}</td>
                                        <td class="px-6 py-3 text-right font-semibold text-blue-600">{{ $item['quantity'] }} {{ __('units') }}</td>
                                    </tr>
                                @endforeach
                                <tr class="bg-blue-50 font-bold border-t-2 border-blue-200 dark:bg-blue-900/20 dark:border-blue-700">
                                    <td class="px-6 py-3">{{ __('Total') }} {{ $dept }}</td>
                                    <td class="px-6 py-3 text-right text-blue-900 dark:text-blue-300">{{ $deptQty }} {{ __('units') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endforeach

            <!-- Summary Card -->
            <x-filament::card class="bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/10 dark:to-indigo-900/10 border-2 border-blue-200 dark:border-blue-800">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-center">
                    <div>
                        <p class="text-gray-600 dark:text-gray-400 text-sm uppercase tracking-wider font-semibold">{{ __('Report Month') }}</p>
                        <p class="text-2xl font-bold text-blue-900 dark:text-blue-400">{{ $month }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 dark:text-gray-400 text-sm uppercase tracking-wider font-semibold">{{ __('Grand Total Quantity') }}</p>
                        <p class="text-2xl font-bold text-blue-900 dark:text-blue-400">{{ $totalQty }} {{ __('units') }}</p>
                    </div>
                </div>
            </x-filament::card>
        </div>
    @else
        <x-filament::card class="text-center py-12">
            <x-heroicon-o-document-magnifying-glass class="w-12 h-12 mx-auto text-gray-400 mb-4" />
            <p class="text-gray-500">{{ __('No data for month :month', ['month' => $month]) }}</p>
        </x-filament::card>
    @endif
</div>