@php
    use App\Filament\Support\StockNavigation;

    $activeTab = $activeTab ?? StockNavigation::activeTab();

    $items = [
        [
            'key' => StockNavigation::TAB_STOCK_IN,
            'label' => __('Stock In'),
            'url' => StockNavigation::stockInUrl(),
            'icon' => 'heroicon-o-arrow-down-tray',
        ],
        [
            'key' => StockNavigation::TAB_INVENTORY,
            'label' => __('Inventory'),
            'url' => StockNavigation::inventoryUrl(),
            'icon' => 'heroicon-o-cube',
        ],
        [
            'key' => StockNavigation::TAB_STOCK_OUT,
            'label' => __('Stock Out'),
            'url' => StockNavigation::stockOutUrl(),
            'icon' => 'heroicon-o-arrow-up-tray',
        ],
    ];
@endphp

<nav class="stock-segment" role="tablist" aria-label="{{ StockNavigation::MODULE_LABEL }}">
    @foreach ($items as $item)
        <a
            href="{{ $item['url'] }}"
            role="tab"
            aria-selected="{{ $activeTab === $item['key'] ? 'true' : 'false' }}"
            @class([
                'stock-segment__item',
                'stock-segment__item--active' => $activeTab === $item['key'],
            ])
        >
            <x-filament::icon
                :icon="$item['icon']"
                class="stock-segment__icon h-3.5 w-3.5"
            />
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
