<div class="space-y-3">
    @forelse ($adjustments as $adjustment)
        <div class="rounded-lg border border-gray-200 p-3 text-sm dark:border-gray-700">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-semibold text-gray-900 dark:text-gray-100">
                    {{ $adjustment->old_quantity }} → {{ $adjustment->new_quantity }}
                </span>
                <span class="text-xs text-gray-500">{{ $adjustment->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <div class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                {{ $adjustment->sourceLabel() }}
                @if ($adjustment->actor_name)
                    · {{ $adjustment->actor_name }}
                @endif
            </div>
            @if ($adjustment->notes)
                <div class="mt-2 text-xs text-gray-500">{{ $adjustment->notes }}</div>
            @endif
        </div>
    @empty
        <p class="text-sm text-gray-500">{{ __('No quantity adjustments recorded yet.') }}</p>
    @endforelse
</div>
