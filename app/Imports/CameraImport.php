<?php

namespace App\Imports;

use App\Models\NetworkInfrastructure;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class CameraImport implements ToModel, WithHeadingRow, WithValidation, SkipsEmptyRows
{
    protected array $uploadedImageMap = [];
    protected array $excelDrawingsByRow = [];
    protected int $currentRowIndex = 1; // Row 1 is heading row, data starts at row 2

    /**
     * @param array $uploadedFiles List of relative file paths uploaded via Filament (e.g. ['cameras/CH1.jpg', 'cameras/photos.zip'])
     * @param string|null $excelFilePath Full path to the uploaded Excel file for extracting embedded drawings
     */
    public function __construct(array $uploadedFiles = [], ?string $excelFilePath = null)
    {
        $this->buildImageMap($uploadedFiles);

        if ($excelFilePath && file_exists($excelFilePath)) {
            $this->extractExcelDrawings($excelFilePath);
        }
    }

    /**
     * Extract images inserted directly inside Excel spreadsheet cells (Drawings).
     */
    protected function extractExcelDrawings(string $excelFilePath): void
    {
        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($excelFilePath);
            $worksheet = $spreadsheet->getActiveSheet();

            foreach ($worksheet->getDrawingCollection() as $drawing) {
                $coord  = $drawing->getCoordinates(); // e.g. "G2"
                $rowNum = (int) preg_replace('/[^0-9]/', '', $coord);

                $imageContents = null;
                $extension     = 'png';

                if ($drawing instanceof \PhpOffice\PhpSpreadsheet\Worksheet\Drawing) {
                    $imgPath = $drawing->getPath();
                    if (file_exists($imgPath)) {
                        $imageContents = file_get_contents($imgPath);
                        $extension     = $drawing->getExtension() ?: 'png';
                    }
                } elseif ($drawing instanceof \PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing) {
                    ob_start();
                    call_user_func($drawing->getRenderingFunction(), $drawing->getImageResource());
                    $imageContents = ob_get_contents();
                    ob_end_clean();

                    switch ($drawing->getMimeType()) {
                        case \PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing::MIMETYPE_PNG:
                            $extension = 'png';
                            break;
                        case \PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing::MIMETYPE_GIF:
                            $extension = 'gif';
                            break;
                        case \PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing::MIMETYPE_JPEG:
                            $extension = 'jpg';
                            break;
                    }
                }

                if ($imageContents && $rowNum > 0) {
                    $baseName = 'excel_row_' . $rowNum . '_' . substr(md5($imageContents), 0, 8) . '.' . $extension;
                    $relPath  = 'cameras/' . $baseName;

                    Storage::disk('public')->put($relPath, $imageContents);
                    $this->excelDrawingsByRow[$rowNum] = $relPath;
                }
            }
        } catch (\Throwable $e) {
            // Ignore if file cannot be parsed for embedded drawings
        }
    }

    /**
     * Index uploaded image filenames for quick matching, extracting .zip archives if present.
     */
    protected function buildImageMap(array $uploadedFiles): void
    {
        // 1. Process files passed directly from upload modal (extracting zip files if any)
        foreach ($uploadedFiles as $path) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            if ($ext === 'zip') {
                $this->extractZipArchive($path);
            } else {
                $filename = basename($path);
                $this->addFilenameToMap($filename, $path);
            }
        }

        // 2. Also index existing files in storage/app/public/cameras
        try {
            $existingFiles = Storage::disk('public')->files('cameras');
            foreach ($existingFiles as $path) {
                $filename = basename($path);
                $this->addFilenameToMap($filename, $path);
            }
        } catch (\Throwable $e) {
            // Ignore if directory doesn't exist yet
        }
    }

    /**
     * Extract a .zip archive of image files into storage/app/public/cameras
     */
    protected function extractZipArchive(string $relPath): void
    {
        $fullZipPath = Storage::disk('public')->path($relPath);
        if (!file_exists($fullZipPath)) {
            $fullZipPath = storage_path('app/' . $relPath);
        }

        if (!file_exists($fullZipPath) || !class_exists('ZipArchive')) {
            return;
        }

        $zip = new \ZipArchive();
        if ($zip->open($fullZipPath) === true) {
            $targetDir = Storage::disk('public')->path('cameras');
            if (!file_exists($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                $fileExt   = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));

                if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'])) {
                    $baseName = basename($entryName);

                    // Skip OS hidden files like __MACOSX/._CH1.jpg
                    if (str_contains($entryName, '__MACOSX') || str_starts_with($baseName, '._')) {
                        continue;
                    }

                    $destRelPath  = 'cameras/' . $baseName;
                    $destFullPath = Storage::disk('public')->path($destRelPath);

                    // Extract image
                    copy("zip://" . $fullZipPath . "#" . $entryName, $destFullPath);
                    $this->addFilenameToMap($baseName, $destRelPath);
                }
            }
            $zip->close();
        }

        // Clean up temporary zip file
        if (file_exists($fullZipPath)) {
            @unlink($fullZipPath);
        }
    }

    protected function addFilenameToMap(string $filename, string $path): void
    {
        $nameWithoutExt = pathinfo($filename, PATHINFO_FILENAME);

        // Normalize variations (lowercase, stripped spaces/underscores)
        $cleanExact      = strtolower(trim($filename));
        $cleanNoExt      = strtolower(trim($nameWithoutExt));
        $cleanNormalized = strtolower(preg_replace('/[^a-z0-9]/i', '', $nameWithoutExt));

        if (!isset($this->uploadedImageMap[$cleanExact])) {
            $this->uploadedImageMap[$cleanExact] = $path;
        }
        if (!isset($this->uploadedImageMap[$cleanNoExt])) {
            $this->uploadedImageMap[$cleanNoExt] = $path;
        }
        if ($cleanNormalized && !isset($this->uploadedImageMap[$cleanNormalized])) {
            $this->uploadedImageMap[$cleanNormalized] = $path;
        }
    }

    /**
     * Map Excel row to model.
     */
    public function model(array $row)
    {
        $this->currentRowIndex++; // Row 1 is heading, first data row is 2

        $channel   = $row['channel'] ?? $row['dau_kenh'] ?? $row['đầu kênh'] ?? null;
        $name      = $row['name'] ?? $row['camera_so'] ?? $row['camera số'] ?? $row['camera_name'] ?? null;
        $area      = $row['area'] ?? $row['vi_tri'] ?? $row['vị trí'] ?? null;
        $factory   = $row['factory'] ?? $row['Factory'] ?? $row['xuong'] ?? $row['xưởng'] ?? null;
        $locationId = \App\Filament\Support\InfrastructureFactoryHelper::resolveLocationIdByName($factory);
        $ip        = $row['ip'] ?? $row['ip_address'] ?? null;
        $vlan      = $row['vlan'] ?? $row['vlan_id'] ?? $row['VLAN'] ?? $row['VLAN_ID'] ?? null;
        $mac       = $row['mac'] ?? $row['mac_address'] ?? null;
        $status    = $row['status'] ?? $row['trang_thai'] ?? $row['trạng thái'] ?? null;
        $excelImage= $row['image'] ?? $row['hinh_anh'] ?? $row['hình ảnh'] ?? $row['picture'] ?? null;

        // Skip completely empty rows
        if (empty($name) && empty($channel) && empty($ip) && empty($mac) && empty($area)) {
            return null;
        }

        // Smart fallback if camera name is empty in Excel
        if (empty($name)) {
            if (!empty($channel)) {
                $name = 'Camera ' . trim((string) $channel);
            } elseif (!empty($ip)) {
                $name = 'Camera ' . trim((string) $ip);
            } elseif (!empty($mac)) {
                $name = 'Camera ' . trim((string) $mac);
            } else {
                $name = 'Camera (Chưa đặt tên)';
            }
        }

        // Normalize MAC address
        if ($mac) {
            $mac = strtolower(trim($mac));
        }

        // Normalize IP
        if ($ip) {
            $ip = trim($ip);
        }

        // Normalize status
        $normalizedStatus = 'active';
        if ($status) {
            $statusLower = strtolower(trim($status));
            if (in_array($statusLower, ['inactive', 'maintenance'])) {
                $normalizedStatus = $statusLower;
            }
        }

        $vlanId = $vlan ? trim((string) $vlan) : null;

        // Determine image path (checks: 1. Excel embedded drawing, 2. Text column, 3. Channel, 4. Name, 5. IP)
        $imagePath = $this->resolveImagePath($excelImage, $channel, $name, $ip, $this->currentRowIndex);

        // Upsert by IP or MAC
        $matchKey = [];
        if ($ip) {
            $matchKey = ['ip_address' => $ip];
        } elseif ($mac) {
            $matchKey = ['mac_address' => $mac];
        }

        $data = [
            'category'    => 'camera',
            'location_id' => $locationId,
            'name'        => trim($name),
            'ip_address'  => $ip,
            'vlan_id'     => $vlanId,
            'mac_address' => $mac,
            'channel'     => $channel ? trim((string) $channel) : null,
            'area'        => $area ? trim($area) : null,
            'status'      => $normalizedStatus,
        ];

        if ($imagePath) {
            $data['image'] = $imagePath;
        }

        if (!empty($matchKey)) {
            return NetworkInfrastructure::updateOrCreate($matchKey, $data);
        }

        return new NetworkInfrastructure($data);
    }

    /**
     * Try to match image by Embedded Excel drawing, Excel cell value, Channel, Name, or IP address.
     */
    protected function resolveImagePath(?string $excelImage, ?string $channel, string $name, ?string $ip, int $rowIndex): ?string
    {
        // 1. Check if an image was embedded directly in this Excel row cell
        if (isset($this->excelDrawingsByRow[$rowIndex])) {
            return $this->excelDrawingsByRow[$rowIndex];
        }

        $candidates = [];

        // 2. Direct filename specified in Excel text column
        if (!empty($excelImage)) {
            $candidates[] = trim($excelImage);
            $candidates[] = strtolower(trim($excelImage));
        }

        // 3. Channel name (e.g. CH1)
        if (!empty($channel)) {
            $candidates[] = trim($channel);
            $candidates[] = strtolower(trim($channel));
            $candidates[] = strtolower(preg_replace('/[^a-z0-9]/i', '', $channel));
        }

        // 4. Camera Name (e.g. Camera 01)
        $candidates[] = trim($name);
        $candidates[] = strtolower(trim($name));
        $candidates[] = strtolower(preg_replace('/[^a-z0-9]/i', '', $name));

        // 5. IP address (e.g. 192.168.14.10)
        if (!empty($ip)) {
            $candidates[] = trim($ip);
        }

        foreach ($candidates as $cand) {
            if (isset($this->uploadedImageMap[$cand])) {
                return $this->uploadedImageMap[$cand];
            }
        }

        return null;
    }

    public function rules(): array
    {
        return [
            '*.name'      => ['nullable', 'max:255'],
            '*.camera_so' => ['nullable', 'max:255'],
        ];
    }
}
