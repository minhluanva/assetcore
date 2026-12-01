<?php

namespace App\Services;

use App\Models\Handover;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class HandoverExportService
{
    public function exportToPdf(Handover $handover): string
    {
        return $this->makePdf($handover)->output();
    }

    public function makePdf(Handover $handover)
    {
        $handover->loadMissing([
            'assignments.asset.hardware',
            'user',
            'admin',
            'manager',
            'internalControl',
            'transferor',
        ]);

        $data = $this->prepareData($handover);
        $signatureService = app(SignatureService::class);

        $pdf = Pdf::loadView('pdf.handover', [
            'handover' => $handover,
            'replacements' => $data['replacements'],
            'signatures' => [
                'manager' => $signatureService->toDataUri($handover->manager_signature_path ?: $handover->manager_signature),
                'internal_control' => $signatureService->toDataUri($handover->internal_control_signature_path ?: $handover->internal_control_signature),
                'admin' => $signatureService->toDataUri($handover->admin_signature_path ?: $handover->admin_signature),
                'user' => $signatureService->toDataUri($handover->user_signature_path ?: $handover->user_signature),
            ],
        ]);

        return $pdf->setPaper('A4', 'portrait');
    }

    public function filename(Handover $handover): string
    {
        $handover->loadMissing(['assignments.asset', 'user']);

        $assetCodes = $handover->assignments
            ->map(fn ($a) => $a->asset?->Asset_Code)
            ->filter()
            ->unique()
            ->implode('-');

        $employeeId = $handover->user?->manv ?? $handover->user_id;

        $assetCodes = preg_replace('/[^A-Za-z0-9\-_]/', '', $assetCodes) ?: 'unknown';
        $employeeId = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $employeeId) ?: 'unknown';

        return 'BBBD_' . $assetCodes . '_' . $employeeId . '.pdf';
    }

    protected function prepareData(Handover $handover)
    {
        $adminSignedAt = $handover->admin_signed_at ? $handover->admin_signed_at->format('d/m/Y') : date('d/m/Y');
        $adminDateText = __('Ngày :day tháng :month năm :year', [
            'day' => explode('/', $adminSignedAt)[0],
            'month' => explode('/', $adminSignedAt)[1],
            'year' => explode('/', $adminSignedAt)[2],
        ]);

        $type = $handover->type;
        $transferorName = '';
        $transferorDept = __('Bộ phận IS / Quản lý tài sản');
        $recipientName = '';
        $recipientDept = '';

        if ($type === 'Inbound') {
            $employee = $handover->transferor ?: $handover->user;
            $firstAssignment = $handover->assignments->first();
            $transferorName = $employee
                ? $employee->name
                : ($firstAssignment?->display_holder ?? '');
            $transferorDept = $employee
                ? $employee->department
                : ($firstAssignment?->display_department ?? '');
            $recipientName = $handover->admin ? $handover->admin->name : __('Admin IT');
            $recipientDept = __('Bộ phận IS / Quản lý tài sản');
        } elseif ($type === 'Transfer') {
            $firstAssignment = $handover->assignments->first();
            $recipientName = $handover->user
                ? $handover->user->name
                : ($firstAssignment?->display_holder ?? '');
            $recipientDept = $handover->user
                ? $handover->user->department
                : ($firstAssignment?->display_department ?? '');

            if ($firstAssignment) {
                $previousAssignment = \App\Models\Assignment::where('asset_id', $firstAssignment->asset_id)
                    ->where('id', '<', $firstAssignment->id)
                    ->latest('id')
                    ->first();
                $userA = $previousAssignment ? $previousAssignment->user : null;
                $transferorName = $userA
                    ? $userA->name
                    : ($previousAssignment?->display_holder ?: 'Unknown');
                $transferorDept = $userA
                    ? $userA->department
                    : ($previousAssignment?->display_department ?? '');
            }
        } else {
            $firstAssignment = $handover->assignments->first();
            $transferorName = $handover->admin ? $handover->admin->name : __('Admin IT');
            $transferorDept = __('Bộ phận IS / Quản lý tài sản');
            $recipientName = $handover->user
                ? $handover->user->name
                : ($firstAssignment?->display_holder ?? '');
            $recipientDept = $handover->user
                ? $handover->user->department
                : ($firstAssignment?->display_department ?? '');
        }

        $managerName = $handover->manager_name;
        if (! $managerName) {
            $managerName = $handover->manager ? $handover->manager->name : \App\Models\User::role('manager')->pluck('name')->join(', ');
        }

        $internalAccName = $handover->internal_control_name;
        if (! $internalAccName) {
            $internalAccName = $handover->internalControl ? $handover->internalControl->name : \App\Models\User::role('internal_acc')->pluck('name')->join(', ');
        }

        $printedTransferorName = $type === 'Transfer'
            ? $transferorName
            : ($handover->transferor_name_snapshot ?: ($handover->transferor ? $handover->transferor->name : $transferorName));

        $dynamicRecipientName = $handover->recipient_name_snapshot ?: $recipientName;

        return [
            'replacements' => [
                'department_transferor' => $transferorDept,
                'date_transferor' => $adminDateText,
                'internal_acc' => $internalAccName ?: __('Internal Control'),
                'asset_manager' => $managerName ?: __('Asset Manager'),
                'property_transferor' => $printedTransferorName ?: __('Transferor'),
                'property_recipient' => $dynamicRecipientName,
                'department_recipient' => $recipientDept,
            ],
        ];
    }

    public function exportToExcel(Handover $handover)
    {
        $templatePath = storage_path('app/templates/transferor.xlsx');

        if (! file_exists($templatePath)) {
            return false;
        }

        $spreadsheet = IOFactory::load($templatePath);
        $worksheet = $spreadsheet->getActiveSheet();

        $data = $this->prepareData($handover);
        $replacements = $data['replacements'];
        $assignments = $handover->assignments;
        $templateRowIndex = null;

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

                if ($index > 0) {
                    $worksheet->insertNewRowBefore($currentRowIndex + 1, 1);
                    $currentRowIndex++;

                    foreach ($worksheet->getColumnIterator() as $column) {
                        $colLetter = $column->getColumnIndex();
                        $templateCellValue = $worksheet->getCell($colLetter . $templateRowIndex)->getValue();
                        $worksheet->getCell($colLetter . $currentRowIndex)->setValue($templateCellValue);
                        $worksheet->duplicateStyle(
                            $worksheet->getStyle($colLetter . $templateRowIndex),
                            $colLetter . $currentRowIndex
                        );
                    }
                }

                $itemReplacements = [
                    '{{start_data}}' => $index + 1,
                    '{{asset_code}}' => $asset ? $asset->Asset_Code : '',
                    '{{asset_name}}' => $asset ? $asset->hardware->specifications : '',
                    '{{unit}}' => __('Bộ'),
                    '{{quantity}}' => '1',
                ];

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

        $outputDir = storage_path('app/public/exports');
        if (! file_exists($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $fileName = 'BienBanBanGiao_' . $handover->id . '_' . time() . '.xlsx';
        $outputPath = $outputDir . '/' . $fileName;

        $writer = new Xlsx($spreadsheet);
        $writer->save($outputPath);

        return $outputPath;
    }
}
