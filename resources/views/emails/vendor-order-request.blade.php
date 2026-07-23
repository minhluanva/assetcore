<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; }
        .container { width: 90%; margin: 20px auto; border: 1px solid #e1e1e1; border-radius: 8px; padding: 25px; background-color: #fff; }
        .header { border-bottom: 2px solid #059669; padding-bottom: 15px; margin-bottom: 20px; }
        .header h1 { color: #065f46; margin: 0; font-size: 24px; }
        .meta { font-size: 14px; color: #4b5563; margin-bottom: 20px; background-color: #f0fdf4; padding: 12px; border-radius: 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background-color: #f3f4f6; padding: 12px; text-align: left; border-bottom: 2px solid #e5e7eb; font-weight: 600; }
        td { padding: 12px; border-bottom: 1px solid #f3f4f6; }
        .notes-section { background-color: #f9fafb; border-left: 4px solid #10b981; padding: 15px; margin-top: 20px; border-radius: 0 4px 4px 0; }
        .footer { font-size: 12px; color: #9ca3af; margin-top: 30px; text-align: center; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 12px; font-size: 13px; font-weight: bold; background-color: #dcfce7; color: #166534; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ __('Đơn Đặt Hàng Vật Tư / Sản Phẩm') }}</h1>
        </div>

        <div class="meta">
            <p><strong>{{ __('Kính gửi') }}:</strong> {{ __('Quý Nhà Cung Cấp') }}</p>
            <p><strong>{{ __('Đơn vị yêu cầu') }}:</strong> {{ $senderName }}</p>
            <p><strong>{{ __('Ngày gửi') }}:</strong> {{ now()->format('d/m/Y H:i') }}</p>
        </div>

        <p>{{ __('Xin chào Quý nhà cung cấp, chúng tôi xin gửi danh sách đặt hàng vật tư/sản phẩm như chi tiết bên dưới:') }}</p>

        <table>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>{{ __('Tên mặt hàng / Mô tả') }}</th>
                    <th>{{ __('Mã sản phẩm') }}</th>
                    <th>{{ __('Số lượng') }}</th>
                    <th>{{ __('Đơn vị tính') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td><strong>{{ $item['material_name'] ?? $item['description'] ?? '-' }}</strong></td>
                    <td><code>{{ $item['material_code'] ?? '-' }}</code></td>
                    <td>
                        <span class="badge">{{ $item['quantity'] ?? $item['quantity_ordered'] ?? 1 }}</span>
                    </td>
                    <td>{{ $item['unit'] ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @if($notes)
            <div class="notes-section">
                <strong>{{ __('Ghi chú từ phía mua hàng') }}:</strong><br>
                {!! nl2br(e($notes)) !!}
            </div>
        @endif

        <p style="margin-top: 20px;">{{ __('Vui lòng phản hồi lại email này để phản hồi xác nhận đơn hàng và thời gian giao hàng dự kiến. Xin cảm ơn!') }}</p>

        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('Hệ thống Quản lý Tài sản.') }}</p>
        </div>
    </div>
</body>
</html>
