<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Filter Form -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            {{ $this->form }}
        </div>

        <!-- PHẦN 1: CONSUMABLES MANAGEMENT (Warehouse Outbound) -->
        @if(!empty($reportData))
            <div class="space-y-6">
                <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4 border border-blue-200 dark:border-blue-800">
                    <h2 class="text-xl font-semibold">Consumables Management - Năm {{ $selectedYear }}</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Bàn phím, chuột, mực in, RAM</p>
                </div>

                @php
                    $yearTotalQty = 0;
                    $yearTotalCost = 0;
                @endphp

                @foreach($reportData as $monthData)
                    @php
                        $yearTotalQty += $monthData['total_quantity'];
                        $yearTotalCost += $monthData['total_cost'];
                    @endphp
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
                        <div class="px-6 py-4 bg-blue-50 dark:bg-blue-900/20 border-b">
                            <h3 class="text-lg font-semibold">
                                Tháng {{ $monthData['month'] }}
                            </h3>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-800">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Loại Thiết Bị</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Mã Model</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Số Lượng</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Tổng Giá Trị</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach($monthData['items'] as $item)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $item['type'] }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $item['model'] }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right">{{ number_format($item['quantity']) }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right">{{ number_format($item['cost'], 0, ',', '.') }} ₫</td>
                                        </tr>
                                    @endforeach
                                    <tr class="bg-gray-50 dark:bg-gray-800 font-semibold">
                                        <td colspan="2" class="px-6 py-4 text-sm">Tổng Tháng {{ $monthData['month'] }}</td>
                                        <td class="px-6 py-4 text-sm text-right">{{ number_format($monthData['total_quantity']) }}</td>
                                        <td class="px-6 py-4 text-sm text-right">{{ number_format($monthData['total_cost'], 0, ',', '.') }} ₫</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                <!-- Year Summary -->
                <div class="bg-green-50 dark:bg-green-900/20 rounded-lg shadow p-6 border-2 border-green-200 dark:border-green-800">
                    <h3 class="text-xl font-bold mb-4">Tổng Kết Consumables - Năm {{ $selectedYear }}</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Tổng Số Lượng:</p>
                            <p class="text-2xl font-bold">{{ number_format($yearTotalQty) }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Tổng Giá Trị:</p>
                            <p class="text-2xl font-bold">{{ number_format($yearTotalCost, 0, ',', '.') }} ₫</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- PHẦN 2: MANAGE ASSETS (Asset Assignments) -->
        @if(!empty($assetAssignmentsData))
            <div class="space-y-6 mt-6">
                <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-4 border border-green-200 dark:border-green-800">
                    <h2 class="text-xl font-semibold">Manage Assets - Năm {{ $selectedYear }}</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Hardware, Software, Peripherals được gán cho user</p>
                </div>

                @php
                    $yearTotalAssets = 0;
                @endphp

                @foreach($assetAssignmentsData as $monthData)
                    @php
                        $yearTotalAssets += $monthData['total_count'];
                    @endphp
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
                        <div class="px-6 py-4 bg-green-50 dark:bg-green-900/20 border-b">
                            <h3 class="text-lg font-semibold">
                                Tháng {{ $monthData['month'] }}
                            </h3>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-800">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Loại Asset</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Brand</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Model</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Số Lượng</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach($monthData['items'] as $item)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ ucfirst($item['type']) }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $item['brand'] }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $item['model'] }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right">{{ number_format($item['count']) }}</td>
                                        </tr>
                                    @endforeach
                                    <tr class="bg-gray-50 dark:bg-gray-800 font-semibold">
                                        <td colspan="3" class="px-6 py-4 text-sm">Tổng Tháng {{ $monthData['month'] }}</td>
                                        <td class="px-6 py-4 text-sm text-right">{{ number_format($monthData['total_count']) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                <!-- Year Summary Assets -->
                <div class="bg-green-50 dark:bg-green-900/20 rounded-lg shadow p-6 border-2 border-green-200 dark:border-green-800">
                    <h3 class="text-xl font-bold mb-4">Tổng Kết Assets - Năm {{ $selectedYear }}</h3>
                    <div class="grid grid-cols-1 gap-4">
                        <div>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Tổng Số Assets:</p>
                            <p class="text-2xl font-bold">{{ number_format($yearTotalAssets) }}</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if(empty($reportData) && empty($assetAssignmentsData))
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 text-center text-gray-500">
                Không có dữ liệu cho năm đã chọn.
            </div>
        @endif
    </div>
</x-filament-panels::page>

