@props([
    'activeTab',
    'periodTabs' => null,
    'headerActions' => [],
    'periodSubtitle' => null,
])

@php
    use App\Filament\Support\StockNavigation;

    $sectionHint = match ($activeTab) {
        StockNavigation::TAB_STOCK_IN => __('By Month'),
        StockNavigation::TAB_INVENTORY => __('Aggregate by code'),
        StockNavigation::TAB_STOCK_OUT => __('Warehouse Outbound (Average)'),
        default => null,
    };
@endphp

<div class="stock-module-header">
    <div class="stock-module-header__intro">
        <h2 class="stock-module-header__title">{{ StockNavigation::MODULE_LABEL }}</h2>

        @if (filled($periodSubtitle))
            <p class="stock-module-header__hint">{{ $periodSubtitle }}</p>
        @elseif (filled($sectionHint))
            <p class="stock-module-header__hint">{{ $sectionHint }}</p>
        @endif
    </div>

    <div class="stock-module-header__tabs-row">
        @include('filament.components.stock-tabs', ['activeTab' => $activeTab])
    </div>


    @if (filled($periodTabs) && count($periodTabs) > 0)
        <div class="stock-module-header__period-nav">
            @include('filament.components.stock-period-tabs', ['tabs' => $periodTabs])
        </div>
    @endif
    

</div>
@if (count($headerActions) > 0)
        <div class="stock-module-header__actions">
            <x-filament::actions :actions="$headerActions" />
        </div>
@endif
