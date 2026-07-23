<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111827; }
        h1 { font-size: 20px; color: #1e3a8a; margin: 0 0 8px; }
        .meta { color: #6b7280; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 8px; text-align: left; }
        th { background: #f3f4f6; }
        .notes { margin-top: 16px; padding: 10px; background: #f9fafb; border-left: 3px solid #2563eb; }
        .review-url { margin-top: 14px; font-size: 11px; color: #374151; word-break: break-all; }
    </style>
</head>
<body>
    <h1>{{ __('Inventory Restock Suggestion Report') }}</h1>

    <div class="meta">
        <div><strong>{{ __('Sender') }}:</strong> {{ $userName }}</div>
        <div><strong>{{ __('Report date') }}:</strong> {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    <p>{{ __('The following consumable materials are suggested for restock based on recent usage:') }}</p>

    <table>
        <thead>
            <tr>
                <th>{{ __('Material Name') }}</th>
                <th>{{ __('Material Code') }}</th>
                <th>{{ __('In Stock') }}</th>
                <th>{{ __('Suggested Qty') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($suggestions as $item)
                <tr>
                    <td>{{ $item['material_name'] }}</td>
                    <td>{{ $item['material_code'] }}</td>
                    <td>{{ $item['current_stock'] }} {{ $item['unit'] }}</td>
                    <td>{{ $item['recommended_qty'] }} {{ $item['unit'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($notes)
        <div class="notes">
            <strong>{{ __('Notes') }}:</strong><br>
            {!! nl2br(e($notes)) !!}
        </div>
    @endif

    @if ($reviewUrl)
        <div class="review-url">
            <strong>{{ __('Review link') }}:</strong> {{ $reviewUrl }}
        </div>
    @endif
</body>
</html>
