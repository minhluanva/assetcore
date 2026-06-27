<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Yêu cầu cấp phát vật tư</title>
</head>
<body style="margin:0; padding:0; background-color:#f0f4f8; font-family:Arial, Helvetica, sans-serif; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;">

<!-- Outer wrapper -->
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f0f4f8; padding:32px 16px;">
    <tr>
        <td align="center">

            <!-- Card container -->
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="max-width:600px; width:100%; background-color:#ffffff; border:1px solid #dde3ea;">

                <!-- ===== HEADER ===== -->
                <tr>
                    <td style="background-color:#1d4ed8; padding:32px 36px;">
                        <table width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td>
                                    <!-- Badge -->
                                    <table cellpadding="0" cellspacing="0" border="0" style="margin-bottom:14px;">
                                        <tr>
                                            <td style="background-color:#2563eb; border:1px solid #3b82f6; padding:4px 12px;">
                                                <span style="font-size:11px; font-weight:bold; letter-spacing:1px; color:#bfdbfe; text-transform:uppercase;">&#128203; Yêu cầu vật tư</span>
                                            </td>
                                        </tr>
                                    </table>
                                    <p style="margin:0 0 6px 0; font-size:22px; font-weight:bold; color:#ffffff; line-height:1.3;">Có yêu cầu cấp phát vật tư mới!</p>
                                    <p style="margin:0; font-size:13px; color:#bfdbfe;">Nhân viên đã gửi phiếu yêu cầu, vui lòng xem xét và phê duyệt.</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- ===== META INFO ===== -->
                <tr>
                    <td style="background-color:#f8fafc; padding:0; border-bottom:2px solid #e2e8f0;">
                        <table width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <!-- Họ và tên -->
                                <td width="25%" style="padding:18px 16px 18px 36px; border-right:1px solid #e2e8f0; vertical-align:top;">
                                    <p style="margin:0 0 4px 0; font-size:10px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; color:#6b7280;">Họ và tên</p>
                                    <p style="margin:0; font-size:14px; font-weight:bold; color:#111827;">{{ $requesterName }}</p>
                                </td>
                                <!-- Mã NV -->
                                <td width="20%" style="padding:18px 16px; border-right:1px solid #e2e8f0; vertical-align:top;">
                                    <p style="margin:0 0 4px 0; font-size:10px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; color:#6b7280;">Mã NV</p>
                                    <p style="margin:0; font-size:14px; font-weight:bold; color:#111827;">{{ $requesterManv }}</p>
                                </td>
                                <!-- Bộ phận -->
                                <td width="25%" style="padding:18px 16px; border-right:1px solid #e2e8f0; vertical-align:top;">
                                    <p style="margin:0 0 4px 0; font-size:10px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; color:#6b7280;">Bộ phận</p>
                                    <p style="margin:0; font-size:14px; font-weight:bold; color:#111827;">{{ $department }}</p>
                                </td>
                                <!-- Thời gian -->
                                <td width="30%" style="padding:18px 36px 18px 16px; vertical-align:top;">
                                    <p style="margin:0 0 4px 0; font-size:10px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; color:#6b7280;">Thời gian</p>
                                    <p style="margin:0; font-size:14px; font-weight:bold; color:#111827;">{{ $submittedAt }}</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- ===== ITEMS TABLE ===== -->
                <tr>
                    <td style="padding:28px 36px;">

                        <!-- Section title -->
                        <p style="margin:0 0 16px 0; font-size:11px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; color:#6b7280; padding-bottom:10px; border-bottom:1px solid #e5e7eb;">Danh sách vật tư yêu cầu</p>

                        <!-- Items -->
                        <table width="100%" cellpadding="0" cellspacing="0" border="0">
                            <!-- Table header -->
                            <tr style="background-color:#f1f5f9;">
                                <td width="40" style="padding:10px 14px; font-size:11px; font-weight:bold; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; border-bottom:1px solid #e2e8f0;">#</td>
                                <td style="padding:10px 14px; font-size:11px; font-weight:bold; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; border-bottom:1px solid #e2e8f0;">Mã / Tên vật tư</td>
                                <td width="120" align="center" style="padding:10px 14px; font-size:11px; font-weight:bold; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; border-bottom:1px solid #e2e8f0;">Số lượng</td>
                            </tr>

                            @foreach($items as $i => $item)
                            <tr style="background-color:{{ $i % 2 === 0 ? '#ffffff' : '#f9fafb' }};">
                                <td style="padding:12px 14px; font-size:12px; color:#9ca3af; border-bottom:1px solid #f3f4f6; vertical-align:middle;">{{ $i + 1 }}</td>
                                <td style="padding:12px 14px; border-bottom:1px solid #f3f4f6; vertical-align:middle;">
                                    <p style="margin:0 0 2px 0; font-size:11px; color:#9ca3af; font-family:Courier New, Courier, monospace;">{{ $item['code'] }}</p>
                                    <p style="margin:0; font-size:14px; font-weight:bold; color:#111827;">{{ $item['name'] }}</p>
                                </td>
                                <td align="center" style="padding:12px 14px; border-bottom:1px solid #f3f4f6; vertical-align:middle;">
                                    <table cellpadding="0" cellspacing="0" border="0" align="center">
                                        <tr>
                                            <td style="background-color:#dbeafe; padding:5px 14px; border:1px solid #bfdbfe;">
                                                <span style="font-size:13px; font-weight:bold; color:#1d4ed8;">{{ $item['quantity'] }} {{ $item['unit'] }}</span>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                            @endforeach

                        </table>
                    </td>
                </tr>

                <!-- ===== DIVIDER ===== -->
                <tr>
                    <td style="padding:0 36px;">
                        <table width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td style="border-top:1px solid #e5e7eb; font-size:0; line-height:0;">&nbsp;</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- ===== FOOTER ===== -->
                <tr>
                    <td style="background-color:#f8fafc; padding:24px 36px; text-align:center; border-top:2px solid #e2e8f0;">
                        <!-- CTA Button -->
                        <table cellpadding="0" cellspacing="0" border="0" align="center" style="margin-bottom:16px;">
                            <tr>
                                <td style="background-color:#1d4ed8; padding:0;">
                                    <a href="{{ url('/admin/supply-requests') }}"
                                       style="display:inline-block; background-color:#1d4ed8; color:#ffffff; text-decoration:none; font-size:14px; font-weight:bold; padding:12px 28px; font-family:Arial, Helvetica, sans-serif;">
                                        Xem &amp; Phê duyệt trong Hệ thống &#8594;
                                    </a>
                                </td>
                            </tr>
                        </table>

                        <p style="margin:0; font-size:12px; color:#9ca3af;">
                            Email này được gửi tự động bởi <strong style="color:#6b7280;">AssetCore</strong> &middot; VN Matsuya R&amp;D
                        </p>
                    </td>
                </tr>

            </table>
            <!-- /Card container -->

        </td>
    </tr>
</table>

</body>
</html>