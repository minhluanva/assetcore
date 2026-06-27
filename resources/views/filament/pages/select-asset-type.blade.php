<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-8 p-2 md:p-4 lg:p-6 md:grid-cols-3">
        <a href="{{ route('filament.admin.resources.assets.create-hardware') }}" class="block">
            <div
                class="p-4 transition-shadow bg-white rounded-lg shadow-lg md:p-4 lg:p-6 hover:shadow-xl ring-1 ring-gray-950/5 dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex flex-col items-center">
                    <img src="{{ asset('images/hardware-logo.webp') }}" class="w-full h-auto rounded-lg"
                        loading="lazy" decoding="async"
                        alt="{{ __('Create Hardware') }}" />
                </div>
            </div>
        </a>

        <a href="{{ route('filament.admin.resources.assets.create-software') }}" class="block">
            <div
                class="p-4 transition-shadow bg-white rounded-lg shadow-lg md:p-4 lg:p-6 hover:shadow-xl ring-1 ring-gray-950/5 dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex flex-col items-center">
                    <img src="{{ asset('images/software-logo.webp') }}" class="w-full h-auto rounded-lg"
                        loading="lazy" decoding="async"
                        alt="{{ __('Create Software') }}" />
                </div>
            </div>
        </a>

        <a href="{{ route('filament.admin.resources.assets.create-peripherals') }}" class="block">
            <div
                class="p-4 transition-shadow bg-white rounded-lg shadow-lg md:p-4 lg:p-6 hover:shadow-xl ring-1 ring-gray-950/5 dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex flex-col items-center">
                    <img src="{{ asset('images/peripherals-logo.webp') }}" class="w-full h-auto rounded-lg"
                        loading="lazy" decoding="async"
                        alt="{{ __('Create Peripherals') }}" />
                </div>
            </div>
    </div>
</x-filament-panels::page>
