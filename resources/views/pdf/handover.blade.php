<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('Handover Protocol') }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: #333;
        }
        .container {
            padding: 20px 28px;
        }

        /* HEADER */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #000;
            margin-bottom: 16px;
        }
        .header-table td {
            border: 1px solid #000;
            padding: 8px 10px;
            vertical-align: middle;
        }
        .company-cell {
            width: 40%;
        }
        .company-name {
            font-weight: bold;
            font-size: 11px;
            line-height: 1.6;
        }
        .doc-number {
            font-size: 10px;
            color: #555;
            margin-top: 4px;
        }
        .national-slogan {
            text-align: center;
            width: 60%;
        }
        .slogan-main {
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 4px;
        }
        .slogan-sub {
            text-decoration: underline;
            font-size: 11px;
        }

        /* TITLE */
        .title-section {
            text-align: center;
            margin: 18px 0 16px;
        }
        .main-title {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .sub-title {
            font-style: italic;
            font-size: 10px;
            color: #555;
        }

        /* INFO */
        .info-section {
            margin-bottom: 14px;
        }
        .info-row {
            margin-bottom: 6px;
            font-size: 11px;
        }

        /* REP TABLE */
        .rep-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 10px;
        }
        .rep-table td {
            padding: 4px 0;
            font-size: 11px;
            vertical-align: top;
        }
        .rep-label {
            width: 38%;
        }
        .rep-role {
            width: 32%;
            font-weight: bold;
        }   
        .rep-dept {
            width: 30%;
        }

        /* DATA TABLE */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            border: 1.5px solid #000;
        }
        .data-table th {
            border: 1px solid #000;
            padding: 6px 5px;
            text-align: center;
            font-weight: bold;
            background-color: #f0f0f0;
            font-size: 11px;
        }
        .data-table td {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
            font-size: 11px;
        }
        .data-table td.text-left {
            text-align: left;
            padding-left: 8px;
        }

        /* REASON */
        .reason-section {
            margin-top: 14px;
            font-size: 11px;
        }
        .reason-section .label {
            margin-bottom: 6px;
            font-weight: bold;
        }
        .reason-line {
            border-bottom: 1px dotted #888;
            min-height: 20px;
            margin-bottom: 8px;
            padding-bottom: 2px;
            font-size: 11px;
        }

        /* SIGNATURE */
        .signature-section {
            margin-top: 28px;
        }
        .sig-date {
            text-align: right;
            font-style: italic;
            font-size: 10px;
            margin-bottom: 16px;
            color: #444;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }
        .signature-table td {
            width: 25%;
            text-align: center;
            vertical-align: top;
            padding: 0 6px;
        }
        .sig-title {
            font-weight: bold;
            font-size: 11px;
            line-height: 1.5;
            margin-bottom: 3px;
        }
        .sig-desc {
            font-style: italic;
            font-size: 9px;
            color: #666;
            margin-bottom: 8px;
        }
        .sig-space {
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 6px;
        }
        .sig-image {
            max-width: 110px;
            max-height: 55px;
            display: block;
            margin: 0 auto;
        }
        .sig-name {
            font-weight: bold;
            font-size: 11px;
            margin-top: 4px;
            border-top: 1px solid #ccc;
            padding-top: 4px;
        }
    </style>
</head>
<body>
    <div class="container">

        {{-- HEADER --}}
        <table class="header-table">
            <tr>
                <td class="company-cell">
                    <img src="{{ public_path('images/abbreviate-company-logo.png') }}" style="height: 28px; margin-bottom: 4px; display: block;">
                    <div class="company-name">CÔNG TY TNHH MATSUYA R&amp;D (VIỆT NAM)</div>
                    <div class="doc-number">Số: {{ $handover->id }}/ .........</div>
                </td>
                <td class="national-slogan">
                    <div class="slogan-main">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
                    <div class="slogan-sub">Độc lập – Tự do – Hạnh phúc</div>
                </td>
            </tr>
        </table>

        {{-- TITLE --}}
        <div class="title-section">
            <div class="main-title">Biên bản điều chuyển tài sản cố định, công cụ dụng cụ</div>
            <div class="sub-title">(V/v: Điều chuyển tài sản, công cụ dụng cụ sang bộ phận khác)</div>
        </div>

        {{-- INFO --}}
        <div class="info-section">
            <div class="info-row">
                Xét đề nghị và nhu cầu sử dụng tài sản của bộ phận:
                <strong>{{ $replacements['department_transferor'] ?? 'IS/IT' }}</strong>
            </div>
            <div class="info-row">
                Hôm nay, <strong>{{ $replacements['date_transferor'] ?? date('d/m/Y') }}</strong>, Đại diện các bên gồm có:
            </div>

            <table class="rep-table">
                <tr>
                    <td class="rep-label">1. Ông/Bà: <strong>{{ $replacements['internal_acc'] ?? '....................' }}</strong></td>
                    <td class="rep-label">Đại diện: KIỂM SOÁT NỘI BỘ</td>
                    <td class="rep-dept">Bộ phận: Accounting</td>
                </tr>
                <tr>
                    <td class="rep-label">2. Ông/Bà: <strong>{{ $replacements['asset_manager'] ?? '....................' }}</strong></td>
                    <td class="rep-label">Đại diện: QUẢN LÝ TÀI SẢN (*)</td>
                    <td class="rep-dept">Bộ phận: IS</td>
                </tr>
                <tr>
                    <td class="rep-label">3. Ông/Bà: <strong>{{ $replacements['property_transferor'] ?? '....................' }}</strong></td>
                    <td class="rep-label">Đại diện: BÊN GIAO TÀI SẢN</td>
                    <td class="rep-dept">Bộ phận: {{ $replacements['department_transferor'] ?? 'IS/IT' }}</td>
                </tr>
                <tr>
                    <td class="rep-label">4. Ông/Bà: <strong>{{ $replacements['property_recipient'] ?? '....................' }}</strong></td>
                    <td class="rep-label">Đại diện: BÊN NHẬN TÀI SẢN</td>
                    <td class="rep-dept">Bộ phận: {{ $replacements['department_recipient'] ?? '....................' }}</td>
                </tr>
            </table>

            <div class="info-row">Cùng tiến hành điều chuyển, bàn giao các loại tài sản – công cụ, dụng cụ theo danh mục sau:</div>
        </div>

        {{-- DATA TABLE --}}
        <table class="data-table">
            <thead>
                <tr>
                    <th width="5%">STT</th>
                    <th width="15%">Mã tài sản</th>
                    <th width="44%">Tên tài sản</th>
                    <th width="10%">Đơn vị tính</th>
                    <th width="10%">Số lượng</th>
                    <th width="16%">Ghi chú</th>
                </tr>
            </thead>
            <tbody>
                @foreach($handover->assignments as $index => $assignment)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $assignment->asset->Asset_Code ?? 'N/A' }}</td>
                    <td class="text-left">{{ $assignment->asset->hardware->specifications ?? 'N/A' }}</td>


                    <td>{{ __('Bộ') }}</td>
                    <td>1</td>
                    <td></td>
                </tr>
                @endforeach
            </tbody>
        </table>

        {{-- REASON --}}
        <div class="reason-section">
            <div class="label">Lý do điều chuyển:</div>
            <div class="reason-line">1/. {{ $handover->condition_notes }}</div>
            <div class="reason-line">2/. </div>
        </div>

        {{-- SIGNATURE --}}
        <div class="signature-section">
            <div class="sig-date">{{ $replacements['date_transferor'] }}</div>
            <table class="signature-table">
                <tr>
                    <td>
                        <div class="sig-title">BỘ PHẬN<br>QUẢN LÝ TÀI SẢN</div>
                        <div class="sig-desc">(Ký, ghi rõ họ tên)</div>
                        <div class="sig-space">
                            @if($handover->manager_signature)
                                <img src="{{ $handover->manager_signature }}" class="sig-image">
                            @endif
                        </div>
                        <div class="sig-name">{{ $replacements['asset_manager'] }}</div>
                    </td>
                    <td>
                        <div class="sig-title">BỘ PHẬN<br>KIỂM SOÁT NỘI BỘ</div>
                        <div class="sig-desc">(Ký, ghi rõ họ tên)</div>
                        <div class="sig-space">
                            @if($handover->internal_control_signature)
                                <img src="{{ $handover->internal_control_signature }}" class="sig-image">
                            @endif
                        </div>
                        <div class="sig-name">{{ $replacements['internal_acc'] }}</div>
                    </td>
                    <td>
                        <div class="sig-title">ĐẠI DIỆN<br>BÊN GIAO TÀI SẢN</div>
                        <div class="sig-desc">(Ký, ghi rõ họ tên)</div>
                        <div class="sig-space">
                            @if($handover->admin_signature)
                                <img src="{{ $handover->admin_signature }}" class="sig-image">
                            @endif
                        </div>
                        <div class="sig-name">{{ $replacements['property_transferor'] }}</div>
                    </td>
                    <td>
                        <div class="sig-title">ĐẠI DIỆN<br>BÊN NHẬN TÀI SẢN</div>
                        <div class="sig-desc">(Ký, ghi rõ họ tên)</div>
                        <div class="sig-space">
                            @if($handover->user_signature)
                                <img src="{{ $handover->user_signature }}" class="sig-image">
                            @endif
                        </div>
                        <div class="sig-name">{{ $replacements['property_recipient'] }}</div>
                    </td>
                </tr>
            </table>
        </div>

    </div>
</body>
</html>