<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <h2 class="text-xl font-semibold mb-4">{{ __('Summary Information') }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Peripheral Type') }}</p>
                    <p class="font-medium">{{ $this->peripheralTypeName ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Material') }}</p>
                    <p class="font-medium">{{ $this->materialName ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('User') }}</p>
                    <p class="font-medium">{{ $this->userName ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Outbound Month') }}</p>
                    <p class="font-medium">{{ $this->outboundMonth ?? 'N/A' }}</p>
                </div>
            </div>
        </div>

        <div>
            <h3 class="text-lg font-semibold mb-4">{{ __('Batch Details') }}</h3>
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
