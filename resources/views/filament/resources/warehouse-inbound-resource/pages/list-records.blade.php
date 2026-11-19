<x-filament-panels::page
    @class([
        'fi-resource-list-records-page',
        'fi-resource-' . str_replace('/', '-', $this->getResource()::getSlug()),
        'fi-stock-module-page',
    ])
>
    <div class="flex flex-col gap-y-6">
        @include('filament.components.stock-module-header', [
            'activeTab' => $this->getStockModuleActiveTab(),
            'periodTabs' => $this->getStockPeriodTabs(),
            'periodSubtitle' => $this->getStockPeriodSubtitle(),
            'headerActions' => $this->getCachedHeaderActions(),
        ])

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE, scopes: $this->getRenderHookScopes()) }}

        {{ $this->table }}

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER, scopes: $this->getRenderHookScopes()) }}
    </div>
</x-filament-panels::page>
