<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex flex-col gap-4">
            <h2 class="text-xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-2xl">
                {{ __('How can we help you today?') }}
            </h2>
            
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach($this->getActions() as $action)
                    <a href="{{ $action['url'] }}" class="flex items-center gap-4 p-6 transition-all duration-200 border rounded-xl hover:shadow-lg dark:hover:shadow-blue-900/10 group
                        @if($action['color'] === 'success') border-green-200 bg-green-50/50 hover:border-green-400 dark:bg-green-950/20 dark:border-green-900 @endif
                        @if($action['color'] === 'danger') border-rose-200 bg-rose-50/50 hover:border-rose-400 dark:bg-rose-950/20 dark:border-rose-900 @endif
                    ">
                        <div class="p-3 transition-transform duration-200 bg-white border shadow-sm rounded-lg dark:bg-gray-800 group-hover:scale-110 
                            @if($action['color'] === 'success') text-green-600 border-green-100 @endif
                            @if($action['color'] === 'danger') text-rose-600 border-rose-100 @endif
                        ">
                            <x-filament::icon
                                :icon="$action['icon']"
                                class="w-8 h-8"
                            />
                        </div>
                        
                        <div>
                            <span class="text-lg font-bold
                                @if($action['color'] === 'success') text-green-900 dark:text-green-300 @endif
                                @if($action['color'] === 'danger') text-rose-900 dark:text-rose-300 @endif
                            ">
                                {{ $action['label'] }}
                            </span>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                @if($action['color'] === 'success') {{ __('Need new equipment for your work?') }} @endif
                                @if($action['color'] === 'danger') {{ __('Having technical trouble with your current assets?') }} @endif
                            </p>
                        </div>

                        <div class="ml-auto transition-transform duration-200 group-hover:translate-x-1">
                            <x-filament::icon
                                icon="heroicon-m-chevron-right"
                                class="w-5 h-5 @if($action['color'] === 'success') text-green-400 @else text-rose-400 @endif"
                            />
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
