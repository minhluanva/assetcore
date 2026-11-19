@if (count($tabs) > 0)
    <nav class="stock-period" role="tablist" aria-label="{{ __('Period filter') }}">
        <div class="stock-period__track">
            @foreach ($tabs as $tab)
                <a
                    href="{{ $tab['url'] }}"
                    role="tab"
                    aria-selected="{{ $tab['active'] ? 'true' : 'false' }}"
                    @class([
                        'stock-period__chip',
                        'stock-period__chip--active' => $tab['active'],
                        'stock-period__chip--back' => $tab['key'] === 'years',
                    ])
                >
                    @if ($tab['key'] === 'years')
                        <x-filament::icon icon="heroicon-m-chevron-left" class="stock-period__back-icon h-3 w-3" />
                    @endif

                    <span>{{ $tab['label'] }}</span>

                    @if (filled($tab['badge'] ?? null))
                        <span class="stock-period__badge">{{ $tab['badge'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </nav>
@endif
