<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; }
        .container { width: 90%; margin: 20px auto; border: 1px solid #e1e1e1; border-radius: 8px; padding: 25px; background-color: #fff; }
        .header { border-bottom: 2px solid #3b82f6; padding-bottom: 15px; margin-bottom: 20px; }
        .header h1 { color: #1e3a8a; margin: 0; font-size: 24px; }
        .meta { font-size: 14px; color: #6b7280; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background-color: #f3f4f6; padding: 12px; text-align: left; border-bottom: 2px solid #e5e7eb; font-weight: 600; }
        td { padding: 12px; border-bottom: 1px solid #f3f4f6; }
        .notes-section { background-color: #f9fafb; border-left: 4px solid #3b82f6; padding: 15px; margin-top: 20px; border-radius: 0 4px 4px 0; }
        .footer { font-size: 12px; color: #9ca3af; margin-top: 30px; text-align: center; }
        .qty-alert { color: #ef4444; font-weight: bold; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 12px; background-color: #dcfce7; color: #166534; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ __('Báo cáo Gợi ý Nhập kho Vật tư') }}</h1>
        </div>

        <div class="meta">
            <p><strong>{{ __('Người gửi') }}:</strong> {{ $userName }}</p>
            <p><strong>{{ __('Ngày báo cáo') }}:</strong> {{ now()->format('d/m/Y H:i') }}</p>
        </div>

        <p>{{ __('Dưới đây là danh sách các vật tư tiêu hao cần được bổ sung dựa trên tần suất sử dụng thực tế trong các tháng gần đây:') }}</p>

        @if($reviewUrl)
            <div style="text-align: center; margin: 24px 0;">
                <a href="{{ $reviewUrl }}" style="display: inline-block; background-color: #2563eb; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 15px;">
                    {{ __('Xem & điều chỉnh đề xuất') }}
                </a>
                <p style="font-size: 13px; color: #6b7280; margin-top: 10px;">
                    {{ __('Bạn có thể thay đổi số lượng và xác nhận đặt hàng trực tiếp qua link trên.') }}
                </p>
            </div>
        @endif

        <p style="font-size: 13px; color: #6b7280; margin-bottom: 16px;">
            {{ __('A PDF copy of this report is attached for your records.') }}
        </p>

        <table>
            <thead>
                <tr>
                    <th>{{ __('Tên vật tư') }}</th>
                    <th>{{ __('Mã vật tư') }}</th>
                    <th>{{ __('Tồn hiện tại') }}</th>
                    <th>{{ __('Số lượng đề xuất') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($suggestions as $item)
                <tr>
                    <td><strong>{{ $item['material_name'] }}</strong></td>
                    <td><code>{{ $item['material_code'] }}</code></td>
                    <td>
                        {{ $item['current_stock'] }} {{ $item['unit'] }}
                    </td>
                    <td>
                        <span class="badge">{{ $item['recommended_qty'] }} {{ $item['unit'] }}</span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @if($notes)
            <div class="notes-section">
                <strong>{{ __('Ghi chú/Đề xuất thêm') }}:</strong><br>
                {!! nl2br(e($notes)) !!}
            </div>
        @endif

        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('Hệ thống Quản lý Tài sản.') }}</p>
        </div>
    </div>
</body>
</html>
