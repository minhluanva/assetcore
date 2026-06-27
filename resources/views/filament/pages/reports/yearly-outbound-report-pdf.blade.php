<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Yearly Outbound Report - {{ $selectedYear }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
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
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 6px;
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
            font-size: 13px;
            padding: 8px;
        }
        .month-header {
            background-color: #E7E6E6;
            font-weight: bold;
            padding: 8px;
        }
        .total-row {
            background-color: #FFE699;
            font-weight: bold;
        }
        .year-summary {
            background-color: #C5E0B4;
            padding: 15px;
            margin-top: 20px;
            border: 2px solid #70AD47;
        }
        .text-right {
            text-align: right;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Yearly Outbound Report - {{ $selectedYear }}</h1>
        <p>Date: {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    @if(!empty($reportData))
        <div class="section-header">Consumables Management</div>
        @php
            $yearTotalQty = 0;
            $yearTotalCost = 0;
        @endphp
        @foreach($reportData as $monthData)
            @php
                $yearTotalQty += $monthData['total_quantity'];
                $yearTotalCost += $monthData['total_cost'];
            @endphp
            <div class="month-header">Tháng {{ $monthData['month'] }}</div>
            <table>
                <thead>
                    <tr>
                        <th>Loại Thiết Bị</th>
                        <th>Mã Model</th>
                        <th class="text-right">Số Lượng</th>
                        <th class="text-right">Tổng Giá Trị (VND)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($monthData['items'] as $item)
                        <tr>
                            <td>{{ $item['type'] }}</td>
                            <td>{{ $item['model'] }}</td>
                            <td class="text-right">{{ number_format($item['quantity']) }}</td>
                            <td class="text-right">{{ number_format($item['cost'], 0, ',', '.') }} VND</td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="2"><strong>Tổng Tháng {{ $monthData['month'] }}</strong></td>
                        <td class="text-right"><strong>{{ number_format($monthData['total_quantity']) }}</strong></td>
                        <td class="text-right"><strong>{{ number_format($monthData['total_cost'], 0, ',', '.') }} VND</strong></td>
                    </tr>
                </tbody>
            </table>
        @endforeach

        <div class="year-summary">
            <h3 style="margin-top: 0;">Tổng Kết Consumables - Year {{ $selectedYear }}</h3>  
            <p><strong>Total Quantity:</strong> {{ number_format($yearTotalQty) }}</p>
            <p><strong>Total Value:</strong> {{ number_format($yearTotalCost, 0, ',', '.') }} VND</p>
        </div>
    @endif

    @if(!empty($assetAssignmentsData))
        <div class="section-header" style="margin-top: 30px;">MANAGE ASSETS</div>
        @php
            $yearTotalAssets = 0;
        @endphp
        @foreach($assetAssignmentsData as $monthData)
            @php
                $yearTotalAssets += $monthData['total_count'];
            @endphp
            <div class="month-header">Tháng {{ $monthData['month'] }}</div>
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
                    @foreach($monthData['items'] as $item)
                        <tr>
                            <td>{{ ucfirst($item['type']) }}</td>
                            <td>{{ $item['brand'] }}</td>
                            <td>{{ $item['model'] }}</td>
                            <td class="text-right">{{ number_format($item['count']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="3"><strong>Tổng Tháng {{ $monthData['month'] }}</strong></td>
                        <td class="text-right"><strong>{{ number_format($monthData['total_count']) }}</strong></td>
                    </tr>
                </tbody>
            </table>
        @endforeach

        <div class="year-summary">
            <h3 style="margin-top: 0;">Tổng Kết Assets - Năm {{ $selectedYear }}</h3>
            <p><strong>Tổng Số Assets:</strong> {{ number_format($yearTotalAssets) }}</p>
        </div>
    @endif

    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>

