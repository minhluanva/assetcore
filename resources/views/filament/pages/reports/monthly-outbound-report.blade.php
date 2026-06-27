<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Filter Form -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            {{ $this->form }}
        </div>

        <!-- PHẦN 1: CONSUMABLES MANAGEMENT (Warehouse Outbound) -->
        @if($reportFilters['selectedMonth'] ?? null)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 bg-blue-50 dark:bg-blue-900/20 border-b">
                    <h2 class="text-xl font-semibold">
                        {{ __('Consumables Management') }} - {{ __('Month :month', ['month' => $reportFilters['selectedMonth']]) }}
                    </h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ __('Keyboard, mouse, printer ink, RAM') }}</p>
                </div>

                <div class="p-6">
                    <livewire:reports.monthly-outbound.consumables-table
                        :month="$reportFilters['selectedMonth'] ?? null"
                        :user-id="$reportFilters['selectedUser'] ?? null"
                        :department="$reportFilters['selectedDepartment'] ?? null"
                        wire:key="monthly-outbound-consumables-{{ $reportFilters['selectedMonth'] ?? 'none' }}-{{ $reportFilters['selectedUser'] ?? 'all' }}-{{ $reportFilters['selectedDepartment'] ?? 'all' }}"
                    />
                </div>
            </div>
        @endif

        <!-- PHẦN 2: MANAGE ASSETS (Asset Assignments) -->
        @if($reportFilters['selectedMonth'] ?? null)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 bg-green-50 dark:bg-green-900/20 border-b">
                    <h2 class="text-xl font-semibold">
                        {{ __('Manage Assets') }} - {{ __('Month :month', ['month' => $reportFilters['selectedMonth']]) }}
                    </h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ __('Hardware, Software, Peripherals assigned to users') }}</p>
                </div>

                <div class="p-6">
                    <livewire:reports.monthly-outbound.assets-table
                        :month="$reportFilters['selectedMonth'] ?? null"
                        :user-id="$reportFilters['selectedUser'] ?? null"
                        :department="$reportFilters['selectedDepartment'] ?? null"
                        wire:key="monthly-outbound-assets-{{ $reportFilters['selectedMonth'] ?? 'none' }}-{{ $reportFilters['selectedUser'] ?? 'all' }}-{{ $reportFilters['selectedDepartment'] ?? 'all' }}"
                    />
                </div>
            </div>
        @endif

        @if(!($reportFilters['selectedMonth'] ?? null))
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 text-center text-gray-500">
                {{ __('Please select a month to view the report.') }}
            </div>
        @endif
    </div>
</x-filament-panels::page>

