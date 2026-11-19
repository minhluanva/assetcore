<x-filament-panels::page>
    <div class="space-y-6">
        <div class="p-4 bg-blue-50 border-l-4 border-blue-400 rounded-r-lg dark:bg-blue-950/30">
            <div class="flex">
                <div class="flex-shrink-0">
                    <x-heroicon-s-information-circle class="h-5 w-5 text-blue-400" />
                </div>
                <div class="ml-3 text-sm text-blue-800 dark:text-blue-200">
                    <p class="font-semibold">{{ __('How it works') }}</p>
                    <ol class="mt-2 list-decimal space-y-1 pl-4">
                        <li>{{ __('Generate suggestions and edit quantities.') }}</li>
                        <li>{{ __('Send for Review — buyer adjusts via email link.') }}</li>
                        <li>{{ __('Mark Ordered when agreed, then Receive Stock when goods arrive.') }}</li>
                    </ol>
                </div>
            </div>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
