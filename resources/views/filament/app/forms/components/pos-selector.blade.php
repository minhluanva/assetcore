@php
    $statePath = $getStatePath();
    $userId = auth()->id();
    
    // 1. Frequently requested (Top 6)
    $frequentMaterialIds = \App\Models\SupplyRequest::where('user_id', $userId)
        ->whereNotNull('material_id')
        ->select('material_id', \DB::raw('count(*) as count'))
        ->groupBy('material_id')
        ->orderByDesc('count')
        ->limit(6)
        ->pluck('material_id');
        
    $frequentMaterials = \App\Models\Material::whereIn('id', $frequentMaterialIds)
        ->with('divisions')
        ->get()
        ->sortBy(function($m) use ($frequentMaterialIds) {
            return array_search($m->id, $frequentMaterialIds->toArray());
        })->values();

    // 2. Categories
    $categories = \App\Models\PeripheralType::all();
    
    // 3. All Materials
    $allMaterials = \App\Models\Material::with('divisions')->get();

    // Helper mapping for categories icons/colors
    $defaultMapping = [
        'cartridge' => ['icon' => 'heroicon-o-beaker', 'color' => '#dbeafe', 'text_color' => '#2563eb'],
        'ink' => ['icon' => 'heroicon-o-beaker', 'color' => '#dbeafe', 'text_color' => '#2563eb'],
        'cable' => ['icon' => 'heroicon-o-bolt', 'color' => '#fef9c3', 'text_color' => '#ca8a04'],
        'mouse' => ['icon' => 'heroicon-o-cursor-arrow-rays', 'color' => '#f3e8ff', 'text_color' => '#9333ea'],
        'keyboard' => ['icon' => 'heroicon-o-command-line', 'color' => '#dbeafe', 'text_color' => '#2563eb'],
        'ram' => ['icon' => 'heroicon-o-cpu-chip', 'color' => '#dcfce7', 'text_color' => '#16a34a'],
        'hard drive' => ['icon' => 'heroicon-o-server-stack', 'color' => '#e0e7ff', 'text_color' => '#4f46e5'],
        'rj45' => ['icon' => 'heroicon-o-link', 'color' => '#ffedd5', 'text_color' => '#ea580c'],
    ];

    $formattedCats = $categories->map(function($c) use ($defaultMapping) {
        $nameEn = is_array($c->peripherals_type) ? ($c->peripherals_type['en'] ?? '') : $c->peripherals_type;
        $nameVi = is_array($c->peripherals_type) ? ($c->peripherals_type['vi'] ?? '') : $c->peripherals_type;
        $name = app()->getLocale() == 'vi' ? $nameVi : $nameEn;
        
        $icon = $c->icon;
        $bgColor = $c->bg_color;
        $textColor = '#4b5563';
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
        }
        return [
            'id' => $c->id,
            'name' => $name,
            'icon' => $icon ?: 'heroicon-o-folder',
            'bg' => $bgColor ?: '#f3f4f6',
            'text' => $textColor
        ];
    });

    $formattedMaterials = $allMaterials->map(function($m) {
        $name = is_array($m->material_name) ? ($m->material_name[app()->getLocale()] ?? $m->material_name['en'] ?? '') : $m->material_name;
        // Check stock
        $stock = \App\Models\WarehouseInbound::getAvailableStockByMaterial($m->peripheral_type_id, $m->id);
        
        $divs = $m->divisions->pluck('division_name')->toArray();
        $divHtml = '';
        if(count($divs) > 0) {
            $divHtml = implode(', ', $divs);
        }

        return [
            'id' => $m->id,
            'cat_id' => $m->peripheral_type_id,
            'code' => $m->material_code,
            'name' => $name,
            'unit' => $m->unit,
            'stock' => $stock,
            'image' => $m->image ? asset('storage/' . $m->image) : null,
            'divs' => $divHtml
        ];
    });

    $formattedFrequent = $frequentMaterials->map(function($m) {
        return $m->id;
    })->toArray();
@endphp

<style>
/* Glassmorphism Classes */
.glass-panel {
    background: rgba(255, 255, 255, 0.7);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.5);
}
.dark .glass-panel {
    background: rgba(31, 41, 55, 0.7);
    border: 1px solid rgba(55, 65, 81, 0.5);
}

/* Animations */
@keyframes pop {
    0% { transform: scale(0.95); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
}
.animate-pop { animation: pop 0.3s cubic-bezier(0.16, 1, 0.3, 1); }

/* Custom Scrollbar for Category list */
.hide-scroll::-webkit-scrollbar { display: none; }
.hide-scroll { -ms-overflow-style: none; scrollbar-width: none; }

/* Product Image Hover Zoom - from previous implementation */
.img-zoom-container { position: relative; }
.img-zoom-popup {
    visibility: hidden; opacity: 0;
    position: absolute; bottom: 110%; left: 50%;
    transform: translateX(-50%) translateY(10px);
    width: 300px; height: 300px;
    background-color: white;
    border-radius: 16px;
    box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);
    z-index: 50; transition: all 0.2s ease-in-out;
    border: 2px solid #e5e7eb; pointer-events: none;
    display: flex; align-items: center; justify-content: center; overflow: hidden;
}
.dark .img-zoom-popup { background-color: #1f2937; border-color: #374151; }
.img-zoom-popup img { max-width: 100%; max-height: 100%; object-fit: contain; }
.img-zoom-container:hover .img-zoom-popup {
    visibility: visible; opacity: 1; transform: translateX(-50%) translateY(0);
}
</style>

<div x-data="posSelector()" class="flex flex-col h-[70vh] min-h-[600px] overflow-hidden rounded-2xl bg-gray-50 dark:bg-gray-900 ring-1 ring-gray-200 dark:ring-gray-800 shadow-inner">
    
    {{-- Header: Search & Filter --}}
    <div class="glass-panel sticky top-0 z-20 px-6 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between gap-4">
        <div class="relative flex-1 max-w-xl">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <x-heroicon-o-magnifying-glass class="h-5 w-5 text-gray-400" />
            </div>
            <input x-model="searchQuery" type="text" placeholder="{{ __('Tìm kiếm vật tư (mã, tên)...') }}" class="block w-full pl-10 pr-3 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl leading-5 bg-white dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-shadow">
            
            <button x-show="searchQuery.length > 0" x-on:click="searchQuery = ''" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
        </div>
        
        <div class="flex items-center space-x-2 text-sm text-gray-500 dark:text-gray-400">
            <x-heroicon-o-shopping-bag class="w-5 h-5" />
            <span><span x-text="totalCartItems()" class="font-bold text-primary-600 dark:text-primary-400"></span> {{ __('items') }}</span>
        </div>
    </div>

    {{-- Main Body: Sidebar (Categories) & Content (Materials) --}}
    <div class="flex flex-1 overflow-hidden">
        
        {{-- Sidebar Categories --}}
        <div class="w-64 flex-shrink-0 border-r border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-800/50 overflow-y-auto hide-scroll py-4 px-3 flex flex-col gap-2">
            
            {{-- Frequent Tab --}}
            <button x-on:click="activeCategory = 'frequent'" 
                    :class="activeCategory === 'frequent' ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400 ring-1 ring-primary-500' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800'"
                    class="flex items-center w-full px-3 py-3 rounded-xl transition-all duration-200 text-left group">
                <div class="p-2 rounded-lg bg-orange-100 text-orange-600 mr-3 group-hover:scale-110 transition-transform">
                    <x-heroicon-s-star class="w-5 h-5" />
                </div>
                <div class="flex-1">
                    <span class="block font-semibold text-sm">{{ __('Gợi ý (Hay đặt)') }}</span>
                </div>
            </button>
            
            <div class="my-2 border-t border-gray-100 dark:border-gray-700"></div>

            {{-- Category List --}}
            <template x-for="cat in categories" :key="cat.id">
                <button x-on:click="activeCategory = cat.id; searchQuery = '';" 
                        :class="activeCategory === cat.id ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400 ring-1 ring-primary-500' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800'"
                        class="flex items-center w-full px-3 py-3 rounded-xl transition-all duration-200 text-left group">
                    <div class="p-2 rounded-lg mr-3 group-hover:scale-110 transition-transform" 
                         :style="`background-color: ${cat.bg}; color: ${cat.text}`">
                        <x-dynamic-component :component="'heroicon-o-folder'" class="w-5 h-5 flex-shrink-0" />
                    </div>
                    <div class="flex-1">
                        <span class="block font-medium text-sm" x-text="cat.name"></span>
                    </div>
                </button>
            </template>
        </div>

        {{-- Main Grid --}}
        <div class="flex-1 overscroll-contain overflow-y-auto p-6 bg-gray-50/50 dark:bg-gray-900/50 relative" id="material-grid-container">
            
            {{-- Empty State --}}
            <div x-show="filteredMaterials.length === 0" class="flex flex-col items-center justify-center h-full text-gray-400 animate-pop">
                <x-heroicon-o-inbox class="w-16 h-16 mb-4 text-gray-300 dark:text-gray-600" />
                <p class="text-lg font-medium">{{ __('Không tìm thấy vật tư nào.') }}</p>
                <p class="text-sm mt-1">{{ __('Có thể đã hết hàng hoặc sai từ khóa.') }}</p>
            </div>

            {{-- Grid --}}
            <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 pb-24">
                <template x-for="mat in filteredMaterials" :key="mat.id">
                    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-lg transition-all duration-300 overflow-hidden flex flex-col group animate-pop"
                         :class="cart[mat.id] > 0 ? 'ring-2 ring-primary-500 border-transparent' : ''">
                        
                        {{-- Top: Image & Status --}}
                        <div class="relative bg-gray-100 dark:bg-gray-900/50 pt-[75%] img-zoom-container">
                            {{-- Image --}}
                            <template x-if="mat.image">
                                <img :src="mat.image" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            </template>
                            <template x-if="!mat.image">
                                <div class="absolute inset-0 flex items-center justify-center text-gray-300 dark:text-gray-600">
                                    <x-heroicon-o-photo class="w-12 h-12" />
                                </div>
                            </template>
                            
                            {{-- Zoom Popup --}}
                            <template x-if="mat.image">
                                <div class="img-zoom-popup">
                                    <img :src="mat.image" alt="Preview">
                                </div>
                            </template>

                            {{-- Badges --}}
                            <div class="absolute top-2 right-2 flex flex-col gap-1 items-end">
                                <span x-show="mat.stock > 0" class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-green-700 bg-green-100 rounded-full shadow-sm" x-text="`Kho: ${mat.stock}`"></span>
                                <span x-show="mat.stock <= 0" class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-red-700 bg-red-100 rounded-full shadow-sm">{{ __('Hết hàng') }}</span>
                            </div>
                        </div>

                        {{-- Body: Info & Actions --}}
                        <div class="p-4 flex-1 flex flex-col">
                            <div class="mb-1 text-xs font-mono text-gray-500 dark:text-gray-400" x-text="mat.code"></div>
                            <h4 class="font-bold text-gray-900 dark:text-white leading-tight mb-2 flex-1" x-text="mat.name"></h4>
                            
                            <div class="text-xs text-gray-500 mb-3 line-clamp-1" x-text="mat.divs ? '{{ __('BPhận:') }} ' + mat.divs : ''"></div>

                            {{-- Action Buttons --}}
                            <div class="mt-auto">
                                {{-- Zero UI --}}
                                <button x-show="!cart[mat.id] && mat.stock > 0" type="button" x-on:click="addToCart(mat.id)" 
                                        class="w-full flex items-center justify-center gap-2 py-2 px-4 rounded-xl bg-gray-50 hover:bg-primary-50 dark:bg-gray-700 dark:hover:bg-primary-900/30 text-gray-700 dark:text-gray-300 hover:text-primary-600 font-semibold transition-colors duration-200">
                                    <x-heroicon-o-plus-circle class="w-5 h-5" /> {{ __('Chọn') }}
                                </button>
                                
                                {{-- Out of stock UI --}}
                                <button x-show="mat.stock <= 0" type="button" disabled
                                        class="w-full py-2 px-4 rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-400 dark:text-gray-500 font-semibold cursor-not-allowed">
                                    {{ __('Hết hàng') }}
                                </button>
                                
                                {{-- Quantity UI --}}
                                <div x-show="cart[mat.id] > 0" class="flex items-center justify-between bg-primary-50 dark:bg-primary-900/20 rounded-xl p-1 border border-primary-200 dark:border-primary-800">
                                    <button type="button" x-on:click="decrement(mat.id)" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white dark:bg-gray-800 text-primary-600 hover:bg-gray-50 shadow-sm transition-colors">
                                        <x-heroicon-m-minus class="w-4 h-4" />
                                    </button>
                                    <div class="flex-1 text-center font-bold text-primary-700 dark:text-primary-400">
                                        <span x-text="cart[mat.id]"></span> 
                                        <span class="text-xs font-normal opacity-70" x-text="mat.unit"></span>
                                    </div>
                                    <button type="button" x-on:click="increment(mat.id, mat.stock)" class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary-600 text-white hover:bg-primary-700 shadow-sm transition-colors">
                                        <x-heroicon-m-plus class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        </div>

                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Sticky Mini Cart Footer --}}
    <div x-show="totalCartItems() > 0" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="transform translate-y-full opacity-0"
         x-transition:enter-end="transform translate-y-0 opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="transform translate-y-0 opacity-100"
         x-transition:leave-end="transform translate-y-full opacity-0"
         class="absolute bottom-6 left-1/2 transform -translate-x-1/2 w-[90%] max-w-2xl glass-panel rounded-2xl shadow-2xl p-4 flex items-center justify-between z-50">
        
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-primary-100 dark:bg-primary-900/50 flex items-center justify-center text-primary-600 shrink-0">
                <x-heroicon-o-shopping-cart class="w-6 h-6" />
            </div>
            <div>
                <p class="font-bold text-gray-900 dark:text-white text-lg leading-none mb-1">
                    <span x-text="totalCartItems()"></span> {{ __('items selected') }}
                </p>
                <div class="flex gap-2 max-w-md overflow-x-auto hide-scroll">
                    <template x-for="(qty, id) in cart" :key="id">
                        <span x-show="qty > 0" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300 whitespace-nowrap">
                            <span x-text="getMaterialName(id)" class="mr-1 max-w-[100px] truncate"></span>
                            <span class="font-bold text-primary-600">x<span x-text="qty"></span></span>
                        </span>
                    </template>
                </div>
            </div>
        </div>

        <div>
            <!-- Filament handles the 'Next' step via its own buttons below the Wizard, 
                 but we can provide a smooth anchor telling users to proceed. -->
            <button type="button" onclick="document.querySelector('.fi-wi-btn-next').click()" class="px-6 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-500 text-white font-bold shadow-md shadow-primary-500/30 transition-all flex items-center gap-2">
                {{ __('Confirm') }} <x-heroicon-m-arrow-right class="w-4 h-4" />
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('posSelector', () => ({
        cart: @entangle($statePath),
        activeCategory: 'frequent',
        searchQuery: '',
        
        categories: @json($formattedCats),
        materials: @json($formattedMaterials),
        frequentIds: @json($formattedFrequent),

        init() {
            if (!this.cart) this.cart = {};
            // If no frequents, default to first category
            if (this.frequentIds.length === 0 && this.categories.length > 0) {
                this.activeCategory = this.categories[0].id;
            }
        },

        get filteredMaterials() {
            if (this.searchQuery.trim() !== '') {
                const q = this.searchQuery.toLowerCase();
                return this.materials.filter(m => 
                    m.name.toLowerCase().includes(q) || 
                    m.code.toLowerCase().includes(q)
                );
            }

            if (this.activeCategory === 'frequent') {
                return this.materials.filter(m => this.frequentIds.includes(m.id));
            }

            return this.materials.filter(m => m.cat_id == this.activeCategory);
        },

        addToCart(id) {
            if (!this.cart[id]) {
                this.cart[id] = 0;
            }
            this.cart[id] = 1;
        },

        increment(id, max) {
            if (this.cart[id] < max) {
                this.cart[id]++;
            }
        },

        decrement(id) {
            if (this.cart[id] > 0) {
                this.cart[id]--;
            }
            if (this.cart[id] === 0) {
                delete this.cart[id];
            }
        },

        totalCartItems() {
            return Object.values(this.cart).filter(v => v > 0).length;
        },

        getMaterialName(id) {
            const m = this.materials.find(mat => mat.id == id);
            return m ? m.name : '';
        }
    }));
});
</script>
