<?php

namespace App\Services;

use App\Models\Handover;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class HandoverExportService
{
    public function exportToPdf(Handover $handover)
    {
        $data = $this->prepareData($handover);
        $replacements = $data['replacements'];

        $pdf = Pdf::loadView('pdf.handover', [
            'handover' => $handover,
            'replacements' => $replacements,
        ]);

        $pdf->setPaper('A4', 'portrait');

        $outputDir = storage_path('app/public/exports');
        if (!file_exists($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        // --- Tạo tên file theo format: BBBD_{AssetCodes}_{EmployeeManv}.pdf ---
        $handover->loadMissing(['assignments.asset', 'user']);

        $assetCodes = $handover->assignments
            ->map(fn ($a) => $a->asset?->Asset_Code)
            ->filter()
            ->unique()
            ->implode('-');

        $employeeId = $handover->user?->manv ?? $handover->user_id;

        // Sanitize để tránh ký tự không hợp lệ trong tên file
        $assetCodes = preg_replace('/[^A-Za-z0-9\-_]/', '', $assetCodes) ?: 'unknown';
        $employeeId = preg_replace('/[^A-Za-z0-9\-_]/', '', $employeeId) ?: 'unknown';

        $relativePath = 'exports/BBBD_' . $assetCodes . '_' . $employeeId . '.pdf';
        $outputPath   = storage_path('app/public/' . $relativePath);

        // Xóa file cũ nếu export lại (tránh rác trên disk)
        if ($handover->pdf_path && file_exists(storage_path('app/public/' . $handover->pdf_path))) {
            @unlink(storage_path('app/public/' . $handover->pdf_path));
        }

        $pdf->save($outputPath);

        // Lưu đường dẫn tương đối vào DB
        $handover->update(['pdf_path' => $relativePath]);

        return $outputPath;
    }

    protected function prepareData(Handover $handover)
    {
        // 1. Chuẩn bị dữ liệu thay thế hằng số
        $adminSignedAt = $handover->admin_signed_at ? $handover->admin_signed_at->format('d/m/Y') : date('d/m/Y');
        $adminDateText = __('Ngày :day tháng :month năm :year', ['day' => explode('/', $adminSignedAt)[0], 'month' => explode('/', $adminSignedAt)[1], 'year' => explode('/', $adminSignedAt)[2]]);
        
        // Xác định động Ai là người giao, Ai là người nhận dựa vào Loại Biên Bản (Type)
        $type = $handover->type;
        $transferorName = '';
        $transferorDept = __('Bộ phận IS / Quản lý tài sản');
        $recipientName = '';
        $recipientDept = '';

        if ($type === 'Inbound') { // Thu hồi từ NV về lại kho IT
            $employee = $handover->transferor ?: $handover->user;
            $transferorName = $employee ? $employee->name : '';
            $transferorDept = $employee ? $employee->department : '';
            $recipientName = $handover->admin ? $handover->admin->name : __('Admin IT');
            $recipientDept = __('Bộ phận IS / Quản lý tài sản');
        } elseif ($type === 'Transfer') { // Luân chuyển từ NV A sang NV B
            $recipientName = $handover->user ? $handover->user->name : '';
            $recipientDept = $handover->user ? $handover->user->department : '';

            $firstAssignment = $handover->assignments->first();
            if ($firstAssignment) {
                $previousAssignment = \App\Models\Assignment::where('asset_id', $firstAssignment->asset_id)
                    ->where('id', '<', $firstAssignment->id)
                    ->latest('id')->first();
                $userA = $previousAssignment ? $previousAssignment->user : null;
                $transferorName = $userA ? $userA->name : 'Unknown';
                $transferorDept = $userA ? $userA->department : '';
            }
        } else { // Outbound (Cấp phát từ IT sang NV)
            $transferorName = $handover->admin ? $handover->admin->name : __('Admin IT');
            $transferorDept = __('Bộ phận IS / Quản lý tài sản');
            $recipientName = $handover->user ? $handover->user->name : '';
            $recipientDept = $handover->user ? $handover->user->department : '';
        }

        // Resolve Signer Names dynamically with Snapshot priority
        // 1. Manager (Quản lý tài sản)
        $managerName = $handover->manager_name;
        if (!$managerName) {
            $managerName = $handover->manager ? $handover->manager->name : \App\Models\User::role('manager')->pluck('name')->join(', ');
        }

        // 2. Internal Control (Kiểm soát nội bộ)
        $internalAccName = $handover->internal_control_name;
        if (!$internalAccName) {
            $internalAccName = $handover->internalControl ? $handover->internalControl->name : \App\Models\User::role('internal_acc')->pluck('name')->join(', ');
        }

        // 3. Transferor (Bên giao)
        // Logic: For Transfer, we PRIORITIZE User A (the original holder) as the printed name.
        // For other types, we prioritize the Signer Snapshot.
        if ($type === 'Transfer') {
            $printedTransferorName = $transferorName; // User A's name resolved above
        } else {
            $printedTransferorName = $handover->transferor_name_snapshot ?: ($handover->transferor ? $handover->transferor->name : $transferorName);
        }

        // 4. Recipient (Bên nhận)
        $dynamicRecipientName = $handover->recipient_name_snapshot ?: $recipientName;

        $replacements = [
            'department_transferor' => $transferorDept,
            'date_transferor' => $adminDateText,
            'internal_acc' => $internalAccName ?: __('Internal Control'), 
            'asset_manager' => $managerName ?: __('Asset Manager'),
            'property_transferor' => $printedTransferorName ?: __('Transferor'), 
            'property_recipient' => $dynamicRecipientName,
            'department_recipient' => $recipientDept,
        ];

        return [
            'replacements' => $replacements,
        ];
    }

    public function exportToExcel(Handover $handover)
    {
        // Đường dẫn file template (Yêu cầu phải có sẵn file này)
        $templatePath = storage_path('app/templates/transferor.xlsx');

        if (!file_exists($templatePath)) {
            // Nếu không có file mẫu thì trả về false để bên ngoài thông báo lỗi
            return false;
        }

        // Đọc file template
        $spreadsheet = IOFactory::load($templatePath);
        $worksheet = $spreadsheet->getActiveSheet();

        // 1. Chuẩn bị dữ liệu thay thế
        $data = $this->prepareData($handover);
        $replacements = $data['replacements'];

        // 2. Xử lý nhân bản dòng cho nhiều tài sản
        $assignments = $handover->assignments;
        $templateRowIndex = null;

        // Tìm dòng chứa {{start_data}} (Dòng mẫu)
        foreach ($worksheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $cellValue = $cell->getValue();
                if (is_string($cellValue) && strpos($cellValue, '{{start_data}}') !== false) {
                    $templateRowIndex = $row->getRowIndex();
                    break 2;
                }
            }
        }

        if ($templateRowIndex) {
            $currentRowIndex = $templateRowIndex;

            foreach ($assignments as $index => $assignment) {
                $asset = $assignment->asset;
                
                // Nếu không phải thiết bị đầu tiên, chèn thêm dòng mới
                if ($index > 0) {
                    $worksheet->insertNewRowBefore($currentRowIndex + 1, 1);
                    $currentRowIndex++;
                    
                    // Sao chép giá trị (chứa các thẻ {{...}}) từ dòng mẫu sang dòng mới
                    foreach ($worksheet->getColumnIterator() as $column) {
                        $colLetter = $column->getColumnIndex();
                        $templateCellValue = $worksheet->getCell($colLetter . $templateRowIndex)->getValue();
                        $worksheet->getCell($colLetter . $currentRowIndex)->setValue($templateCellValue);
                        
                        // Sao chép định dạng (style)
                        $worksheet->duplicateStyle(
                            $worksheet->getStyle($colLetter . $templateRowIndex),
                            $colLetter . $currentRowIndex
                        );
                    }
                }

                // Chuẩn bị dữ liệu cho thiết bị này
                $isCode = $asset->hardware->IS_Code ?? '';
                $assetCode = $asset ? $asset->Asset_Code : '';
                $fullCode = $assetCode;
                $assetName = $asset ? $asset->hardware->specifications : '';

                $itemReplacements = [
                    '{{start_data}}' => $index + 1,
                    '{{asset_code}}' => $fullCode,
                    '{{asset_name}}' => $assetName,
                    '{{unit}}'       => __('Bộ'),
                    '{{quantity}}'   => '1',
                ];

                // Thay thế dữ liệu trong dòng hiện tại
                foreach ($worksheet->getColumnIterator() as $column) {
                    $colLetter = $column->getColumnIndex();
                    $cell = $worksheet->getCell($colLetter . $currentRowIndex);
                    $val = $cell->getValue();

                    if (is_string($val) && strpos($val, '{{') !== false) {
                        foreach ($itemReplacements as $tag => $replace) {
                            if (strpos($val, $tag) !== false) {
                                $val = str_replace($tag, $replace, $val);
                            }
                        }
                        $cell->setValue($val);
                    }
                }
            }
        }

        // 3. Xử lý thay thế các hằng số còn lại trong toàn bộ file (Ngày tháng, Tên người giao/nhận...)
        foreach ($worksheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $value = $cell->getValue();
                if (is_string($value) && strpos($value, '{{') !== false) {
                    foreach ($replacements as $key => $repl) {
                        $placeHolder = '{{' . $key . '}}';
                        if (strpos($value, $placeHolder) !== false) {
                            $value = str_replace($placeHolder, $repl, $value);
                        }
                    }
                    $cell->setValue($value);
                }
            }
        }


        // 3. Chuẩn bị lưu file mới để tải về
        // Đảm bảo thư mục public/exports tồn tại (để public cho ng dùng tải)
        $outputDir = storage_path('app/public/exports');
        if (!file_exists($outputDir)) {
            mkdir($outputDir, 0755, true);
        }
        $fileName = 'BienBanBanGiao_' . $handover->id . '_' . time() . '.xlsx';
        $outputPath = $outputDir . '/' . $fileName;

        $writer = new Xlsx($spreadsheet);
        $writer->save($outputPath);

        // Trả về URL / đường dẫn file để thao tác tải xuống
        return $outputPath;
    }
}
