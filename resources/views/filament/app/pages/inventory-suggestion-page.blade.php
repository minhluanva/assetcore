<x-filament-panels::page>
    <div class="space-y-6">
        <div class="p-4 bg-blue-50 border-l-4 border-blue-400 rounded-r-lg">
            <div class="flex">
                <div class="flex-shrink-0">
                    <x-heroicon-s-information-circle class="h-5 w-5 text-blue-400" />
                </div>
                <div class="ml-3">
                    <p class="text-sm text-blue-700">
                        {{ __('These suggestions are calculated based on your usage frequency over the last few months. You can adjust the recommended quantities directly in the table or remove items you don\'t wish to include in the report.') }}
                    </p>
                </div>
            </div>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
