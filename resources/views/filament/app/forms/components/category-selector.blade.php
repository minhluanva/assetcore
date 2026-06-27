@php
    $categories = \App\Models\PeripheralType::all();
    $materialCounts = \App\Models\Material::query()
        ->selectRaw('peripheral_type_id, COUNT(*) as items_count')
        ->groupBy('peripheral_type_id')
        ->pluck('items_count', 'peripheral_type_id');
    $statePath = $getStatePath();
    
    // Default fallback mapping in case DB fields are empty
    $defaultMapping = [
        'cartridge' => ['icon' => 'heroicon-o-beaker', 'color' => '#dbeafe', 'text_color' => '#2563eb'],
        'ink' => ['icon' => 'heroicon-o-beaker', 'color' => '#dbeafe', 'text_color' => '#2563eb'],
        'cable' => ['icon' => 'heroicon-o-bolt', 'color' => '#fef9c3', 'text_color' => '#ca8a04'],
        'mouse' => ['icon' => 'heroicon-o-cursor-arrow-rays', 'color' => '#f3e8ff', 'text_color' => '#9333ea'],
        'keyboard' => ['icon' => 'heroicon-o-command-line', 'color' => '#dbeafe', 'text_color' => '#2563eb'],
        'ram' => ['icon' => 'heroicon-o-cpu-chip', 'color' => '#dcfce7', 'text_color' => '#16a34a'],
        'hard drive' => ['icon' => 'heroicon-o-server-stack', 'color' => '#e0e7ff', 'text_color' => '#4f46e5'],
        'rj45' => ['icon' => 'heroicon-o-link', 'color' => '#ffedd5', 'text_color' => '#ea580c'],
        'other' => ['icon' => 'heroicon-o-question-mark-circle', 'color' => '#f3f4f6', 'text_color' => '#4b5563'],
    ];
@endphp

<div x-data="{ state: @entangle($statePath) }" class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4 p-2 md:p-4">
    @foreach($categories as $category)
        @php
            $nameEn = is_array($category->peripherals_type) ? ($category->peripherals_type['en'] ?? '') : $category->peripherals_type;
            $nameVi = is_array($category->peripherals_type) ? ($category->peripherals_type['vi'] ?? '') : $category->peripherals_type;
            
            // Use DB fields if they exist, otherwise use fallback logic
            $icon = $category->icon;
            $bgColor = $category->bg_color;
            $textColor = null;

            if (!$icon || !$bgColor) {
                $lowerName = strtolower($nameEn);
                foreach($defaultMapping as $key => $val) {
                    if (str_contains($lowerName, $key)) {
                        $icon = $icon ?: $val['icon'];
                        $bgColor = $bgColor ?: $val['color'];
                        $textColor = $val['text_color'];
                        break;
                    }
                }
                $icon = $icon ?: 'heroicon-o-question-mark-circle';
                $bgColor = $bgColor ?: '#f3f4f6';
                $textColor = $textColor ?: '#4b5563';
            }
        @endphp

        <button 
            type="button"
            x-on:click="state = {{ $category->id }};"
            :class="state == {{ $category->id }} ? 'ring-2 ring-primary-500 border-primary-500 bg-primary-50' : 'border-gray-200 hover:border-primary-300 hover:shadow-md bg-white'"
            class="flex flex-col items-center justify-center p-3 md:p-6 rounded-2xl border transition-all duration-200 group text-center"
        >
            <div class="p-3 md:p-4 rounded-full mb-2 md:mb-4 group-hover:scale-110 transition-transform duration-200" 
                 style="background-color: {{ $bgColor }}; color: {{ $textColor ?? 'inherit' }};">
                @svg($icon, 'w-6 h-6 md:w-8 md:h-8')
            </div>
            
            <h3 class="font-bold text-gray-800 text-sm md:text-lg mb-1 line-clamp-1">
                {{ $category->peripherals_type }}
            </h3>
            
            <span class="text-[10px] md:text-sm text-gray-500">
                {{ (int) ($materialCounts[$category->id] ?? 0) }} {{ __('items') }}
            </span>
        </button>
    @endforeach
</div>

