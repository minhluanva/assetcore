<div class="space-y-4 text-sm">
    <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-900">
        <div><strong>{{ __('Sent to') }}:</strong> {{ $batch->recipient_email }}</div>
        <div class="mt-1">
            <strong>{{ __('Expires') }}:</strong>
            {{ $batch->token_expires_at->format('d/m/Y H:i') }}
            @if ($batch->isExpired())
                <span class="ml-2 font-semibold text-danger-600">{{ __('Expired') }}</span>
            @endif
        </div>
    </div>

    <div>
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">
            {{ __('Review link') }}
        </label>
        <input
            type="text"
            readonly
            value="{{ $batch->reviewUrl() }}"
            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs dark:border-gray-600 dark:bg-gray-900"
            onclick="this.select()"
        >
        <p class="mt-2 text-xs text-gray-500">
            {{ __('Share this link with the buyer so they can adjust quantities and confirm the order.') }}
        </p>
    </div>
</div>
