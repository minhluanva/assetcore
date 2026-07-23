<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetStatus;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AssetDisposalExportService
{
    protected const TEMPLATE_SHEET = 'KS2023-02-01';

    public function exportDisposingAssets(): string|false
    {
        $disposingStatus = AssetStatus::query()
            ->where('asset_status', 'Disposing')
            ->first();

        if (!$disposingStatus) {
            return false;
        }

        $assets = Asset::query()
            ->where('asset_type', 'hardware')
            ->where('asset_status', $disposingStatus->id)
            ->with(['hardware', 'purchases.vendor', 'model.brand'])
            ->orderBy('Asset_Code')
            ->get();

        return $this->export($assets);
    }

    /**
     * @param  Collection<int, Asset>  $assets
     */
    public function export(Collection $assets): string|false
    {
        $templatePath = storage_path('app/templates/thanh_ly_tai_san.xlsx');

        if (!file_exists($templatePath)) {
            return false;
        }

        if ($assets->isEmpty()) {
            return false;
        }

        $spreadsheet = IOFactory::load($templatePath);
        $worksheet = $spreadsheet->getSheetByName(self::TEMPLATE_SHEET)
            ?? $spreadsheet->getActiveSheet();

        $templateRowIndex = $this->findRowContaining($worksheet, '{{data_start}}');

        if (!$templateRowIndex) {
            return false;
        }

        $this->replaceHeaderPlaceholders($worksheet);

        $count = $assets->count();

        // Bước 1: Insert & copy tất cả rows trong khi template row còn placeholder
        for ($i = 1; $i < $count; $i++) {
            $worksheet->insertNewRowBefore($templateRowIndex + $i, 1);
            $this->copyRow($worksheet, $templateRowIndex, $templateRowIndex + $i);
        }

        // Bước 2: Fill data vào từng row
        foreach ($assets->values() as $index => $asset) {
            $this->fillAssetRow($worksheet, $templateRowIndex + $index, $asset, $index + 1);
        }

        $outputDir = storage_path('app/public/exports');

        if (!file_exists($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $fileName = 'PhieuDeNghiThanhLy_' . date('Y-m-d_His') . '.xlsx';
        $outputPath = $outputDir . '/' . $fileName;

        (new Xlsx($spreadsheet))->save($outputPath);

        return $outputPath;
    }

    protected function replaceHeaderPlaceholders(Worksheet $worksheet): void
    {
        $now = now();
        $replacements = [
            '{{Date}}' => __('Ngày :day tháng :month năm :year', [
                'day' => $now->format('d'),
                'month' => $now->format('m'),
                'year' => $now->format('Y'),
            ]),
            '{{year}}' => $now->format('Y'),
        ];

        foreach ($worksheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $value = $cell->getValue();

                if (!is_string($value) || !str_contains($value, '{{')) {
                    continue;
                }

                foreach ($replacements as $placeholder => $replacement) {
                    $value = str_replace($placeholder, $replacement, $value);
                }

                $cell->setValue($value);
            }
        }
    }

    protected function fillAssetRow(Worksheet $worksheet, int $rowIndex, Asset $asset, int $sequence): void
    {
        $purchase = $asset->purchases->sortByDesc('purchase_order_date')->first();

        $itemReplacements = [
            '{{data_start}}' => (string) $sequence,
            '{{asset_code}}' => $this->formatAssetCode($asset),
            '{{asset_name}}' => $this->formatAssetName($asset),
            '{{vendor}}' => $purchase?->vendor?->name ?? '',
        ];

        foreach ($worksheet->getColumnIterator() as $column) {
            $colLetter = $column->getColumnIndex();
            $cell = $worksheet->getCell($colLetter . $rowIndex);
            $value = $cell->getValue();

            if (is_string($value) && str_contains($value, '{{')) {
                foreach ($itemReplacements as $placeholder => $replacement) {
                    $value = str_replace($placeholder, $replacement, $value);
                }

                $cell->setValue($value);
            }
        }
    }

    protected function formatAssetCode(Asset $asset): string
    {
        $assetCode = $asset->Asset_Code ?? '';
        $isCode = $asset->hardware?->IS_Code;

        if ($isCode) {
            return trim($assetCode);
        }

        return $assetCode;
    }

    protected function formatAssetName(Asset $asset): string
    {
        $specifications = $asset->hardware?->specifications;

        if ($specifications) {
            return $specifications;
        }

        if ($asset->model?->brand) {
            return trim(($asset->model->brand->name ?? '') . ' ' . ($asset->model->name ?? ''));
        }

        return $asset->Asset_Code ?? '';
    }

    protected function findRowContaining(Worksheet $worksheet, string $needle): ?int
    {
        foreach ($worksheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $value = $cell->getValue();

                if (is_string($value) && str_contains($value, $needle)) {
                    return $row->getRowIndex();
                }
            }
        }

        return null;
    }

    protected function copyRow(Worksheet $worksheet, int $sourceRow, int $targetRow): void
    {
        foreach ($worksheet->getColumnIterator() as $column) {
            $colLetter = $column->getColumnIndex();
            $templateValue = $worksheet->getCell($colLetter . $sourceRow)->getValue();
            $worksheet->getCell($colLetter . $targetRow)->setValue($templateValue);
            $worksheet->duplicateStyle(
                $worksheet->getStyle($colLetter . $sourceRow),
                $colLetter . $targetRow
            );
        }
    }
}
