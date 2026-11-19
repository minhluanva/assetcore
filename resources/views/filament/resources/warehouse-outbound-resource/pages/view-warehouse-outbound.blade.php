<x-filament-panels::page>
    <div class="space-y-6">

        {{-- Summary Card --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-5 flex items-center gap-2">
                <x-heroicon-o-document-text class="w-5 h-5 text-primary-500"/>
                {{ __('Summary Information') }}
            </h2>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                <div>
                    <p class="text-xs font-medium text-gray-400 uppercase tracking-wide mb-1">{{ __('Receipt No.') }}</p>
                    <p class="font-semibold text-primary-600 dark:text-primary-400 text-sm">{{ $this->receiptCode }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-gray-400 uppercase tracking-wide mb-1">{{ __('Peripheral Type') }}</p>
                    <p class="font-medium text-gray-900 dark:text-white text-sm">{{ $this->peripheralTypeName ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-gray-400 uppercase tracking-wide mb-1">{{ __('Material') }}</p>
                    <p class="font-medium text-gray-900 dark:text-white text-sm">
                        @if($this->materialCode)
                            <span class="text-gray-400">{{ $this->materialCode }}</span> —
                        @endif
                        {{ $this->materialName ?? 'N/A' }}
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium text-gray-400 uppercase tracking-wide mb-1">{{ __('Outbound Month') }}</p>
                    <p class="font-medium text-gray-900 dark:text-white text-sm">{{ $this->outboundMonth ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-gray-400 uppercase tracking-wide mb-1">{{ __('Employee ID') }}</p>
                    <p class="font-medium text-gray-900 dark:text-white text-sm">{{ $this->userManv ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-gray-400 uppercase tracking-wide mb-1">{{ __('User Name') }}</p>
                    <p class="font-medium text-gray-900 dark:text-white text-sm">{{ $this->userName ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-gray-400 uppercase tracking-wide mb-1">{{ __('Department') }}</p>
                    <p class="font-medium text-gray-900 dark:text-white text-sm">{{ $this->department ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-gray-400 uppercase tracking-wide mb-1">{{ __('Total Quantity') }}</p>
                    <p class="font-bold text-gray-900 dark:text-white text-sm">{{ number_format($this->totalQuantity) }}</p>
                </div>
            </div>

            {{-- Total Value highlight --}}
            <div class="mt-5 pt-5 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <span class="text-sm text-gray-500">{{ __('Grand Total Value') }}</span>
                <span class="text-xl font-bold text-success-600 dark:text-success-400">
                    {{ number_format($this->totalValue, 0, ',', '.') }} ₫
                </span>
            </div>
        </div>

        {{-- Details Table --}}
        <div>
            <h3 class="text-base font-semibold text-gray-700 dark:text-gray-300 mb-3 flex items-center gap-2">
                <x-heroicon-o-table-cells class="w-4 h-4 text-gray-400"/>
                {{ __('Batch Details') }}
            </h3>
            {{ $this->table }}
        </div>

    </div>
</x-filament-panels::page>
