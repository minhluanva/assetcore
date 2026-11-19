<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Báo Cáo Xuất Kho Tháng {{ $selectedMonth }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            margin: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 10px;
            color: #666;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #4472C4;
            color: white;
            font-weight: bold;
        }
        .section-header {
            background-color: #D9E1F2;
            font-weight: bold;
            font-size: 14px;
        }
        .total-row {
            background-color: #FFE699;
            font-weight: bold;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>BÁO CÁO XUẤT KHO THÁNG {{ $selectedMonth }}</h1>
        <p>Ngày xuất: {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    @if(!empty($reportData))
        <h2 style="background-color: #D9E1F2; padding: 10px; margin-top: 20px;">CONSUMABLES MANAGEMENT</h2>
        <table>
            <thead>
                <tr>
                    <th>Loại Thiết Bị</th>
                    <th>Mã Model</th>
                    <th class="text-right">Tổng Số Lượng</th>
                    <th class="text-right">Tổng Giá Trị (₫)</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $grandTotalQty = 0;
                    $grandTotalCost = 0;
                @endphp
                @foreach($reportData as $item)
                    @php
                        $grandTotalQty += $item['total_quantity'];
                        $grandTotalCost += $item['total_cost'];
                    @endphp
                    <tr>
                        <td>{{ $item['type'] }}</td>
                        <td>{{ $item['model'] }}</td>
                        <td class="text-right">{{ number_format($item['total_quantity']) }}</td>
                        <td class="text-right">{{ number_format($item['total_cost'], 0, ',', '.') }} ₫</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="2"><strong>TỔNG CỘNG</strong></td>
                    <td class="text-right"><strong>{{ number_format($grandTotalQty) }}</strong></td>
                    <td class="text-right"><strong>{{ number_format($grandTotalCost, 0, ',', '.') }} ₫</strong></td>
                </tr>
            </tbody>
        </table>
    @endif

    @if(!empty($assetAssignmentsData))
        <h2 style="background-color: #D9E1F2; padding: 10px; margin-top: 20px;">MANAGE ASSETS</h2>
        <table>
            <thead>
                <tr>
                    <th>Loại Asset</th>
                    <th>Brand</th>
                    <th>Model</th>
                    <th class="text-right">Số Lượng</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $grandTotalAssets = 0;
                @endphp
                @foreach($assetAssignmentsData as $item)
                    @php
                        $grandTotalAssets += $item['total_count'];
                    @endphp
                    <tr>
                        <td>{{ ucfirst($item['type']) }}</td>
                        <td>{{ $item['brand'] }}</td>
                        <td>{{ $item['model'] }}</td>
                        <td class="text-right">{{ number_format($item['total_count']) }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="3"><strong>TỔNG CỘNG</strong></td>
                    <td class="text-right"><strong>{{ number_format($grandTotalAssets) }}</strong></td>
                </tr>
            </tbody>
        </table>
    @endif

</body>
</html>

