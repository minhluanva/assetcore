<?php

namespace App\Filament\Actions;

use App\Models\Device;
use App\Models\DeviceLocation;
use App\Models\DeviceType;
use App\Models\Rack;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Csv\Reader;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImportRacksAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'import_racks';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('Import Racks & Devices'))
            ->color('success')
            ->icon('heroicon-o-document-arrow-up')
            ->modalHeading(__('Import Racks & Devices from Excel / CSV'))
            ->modalDescription(__('Upload a CSV or Excel file to batch create Racks and place Devices into U-Slots.'))
            ->action(function (array $data): void {
                $this->process($data['excel_file']);
            })
            ->form([
                \Filament\Forms\Components\FileUpload::make('excel_file')
                    ->label(__('CSV/Excel File'))
                    ->acceptedFileTypes([
                        'text/csv',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'text/plain',
                    ])
                    ->disk('public')
                    ->directory('imports')
                    ->required(),
            ])
            ->extraModalFooterActions([
                Action::make('download_rack_example')
                    ->label(__('Download Example Excel'))
                    ->color('gray')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function () {
                        return response()->streamDownload(function () {
                            echo $this->generateExampleExcel();
                        }, 'example_racks_import.xlsx');
                    }),
            ]);
    }

    protected function generateExampleExcel(): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = [
            'Rack_Name',
            'Location_Name',
            'Position_Detail',
            'Total_U_Slots',
            'Device_Name',
            'Brand',
            'Model',
            'Device_Type',
            'U_Position',
            'U_Size',
            'Management_IP',
            'Service_IP',
            'Notes',
        ];

        foreach ($headers as $col => $header) {
            $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col + 1);
            $sheet->setCellValue($columnLetter . '1', $header);
            $sheet->getStyle($columnLetter . '1')->getFont()->setBold(true);
        }

        $exampleData = [
            ['Rack-A-01', 'Phòng Máy 101', 'Tầng 2 - Dãy A', 42, 'Core Switch 01', 'Cisco', 'Catalyst 3850', 'Switch', '41-42', 2, '192.168.1.2', '', 'Main core switch'],
            ['Rack-A-01', 'Phòng Máy 101', 'Tầng 2 - Dãy A', 42, 'Web Server 01', 'Dell', 'PowerEdge R740', 'Server', '10', 2, '192.168.1.10', '10.0.0.10', 'Web server frontend'],
            ['Rack-A-01', 'Phòng Máy 101', 'Tầng 2 - Dãy A', 42, 'PDU-Main-A', 'APC', 'AP8858', 'PDU', '1', 1, '192.168.1.200', '', 'Primary PDU'],
            ['Rack-A-02', 'Phòng Máy 101', 'Tầng 2 - Dãy A', 42, 'Database Server 01', 'HP', 'ProLiant DL380', 'Server', '5', 4, '192.168.1.15', '10.0.0.15', 'DB Master'],
            ['Rack-B-01', 'Phòng Máy 102', 'Tầng 1 - Khu Server', 48, 'Firewall Cluster 01', 'Fortinet', 'FortiGate 200F', 'Firewall', '40', 1, '192.168.1.254', '', 'HA Pair'],
            ['', 'Phòng Máy 101', 'Gắn trần Tầng 1', '', 'Wifi Access Point 01', 'Aruba', 'AP-505', 'Wifi', '', 1, '192.168.1.50', '', 'Wifi gắn trần khu làm việc'],
            ['', 'Phòng Máy 101', 'Tường Xưởng 1', '', 'Loa thông báo Xưởng 1', 'TOA', 'BS-1030', 'Loa', '', 1, '', '', 'Loa âm thanh xưởng sản xuất'],
            ['', 'Phòng Máy 101', 'Cổng chính', '', 'Camera IP Cổng 01', 'Hikvision', 'DS-2CD2143G0', 'Camera', '', 1, '192.168.1.80', '', 'Camera quan sát cổng chính'],
        ];

        foreach ($exampleData as $rowIndex => $rowData) {
            $row = $rowIndex + 2;
            foreach ($rowData as $col => $value) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col + 1);
                $sheet->setCellValue($columnLetter . $row, $value);
            }
        }

        foreach (range('A', 'K') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'example_racks_import');
        $writer->save($tempFile);

        $content = file_get_contents($tempFile);
        @unlink($tempFile);

        return $content;
    }

    protected function process(string $file): void
    {
        $path = Storage::disk('public')->path($file);
        if (!file_exists($path)) {
            $path = Storage::disk('local')->path($file);
        }
        if (!file_exists($path)) {
            $path = $file;
        }

        if (!file_exists($path)) {
            throw new \Exception("File not found: {$file}");
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $rows = [];

        if (in_array($extension, ['xlsx', 'xls'])) {
            $spreadsheet = IOFactory::load($path);
            $worksheet = $spreadsheet->getActiveSheet();
            $data = $worksheet->toArray();
            if (empty($data)) {
                Notification::make()->title(__('File is empty'))->danger()->send();
                return;
            }

            $headers = array_map('trim', array_map('strval', array_shift($data)));
            foreach ($data as $row) {
                if (array_filter($row)) {
                    $rows[] = array_combine(array_slice($headers, 0, count($row)), $row);
                }
            }
        } else {
            $csv = Reader::createFromPath($path, 'r');
            $csv->setHeaderOffset(0);
            $records = $csv->getRecords();
            foreach ($records as $record) {
                $rows[] = $record;
            }
        }

        $createdRacks = 0;
        $createdDevices = 0;

        DB::beginTransaction();
        try {
            foreach ($rows as $index => $row) {
                $rackName = trim($row['Rack_Name'] ?? $row['rack_name'] ?? '');
                $deviceName = trim($row['Device_Name'] ?? $row['device_name'] ?? '');

                if (empty($rackName) && empty($deviceName)) {
                    continue;
                }

                $locationName = trim($row['Location_Name'] ?? $row['location_name'] ?? '');
                $totalU = (int) ($row['Total_U_Slots'] ?? $row['total_u_slots'] ?? 42);
                if ($totalU <= 0) {
                    $totalU = 42;
                }

                // Location resolution
                $locationId = null;
                if (!empty($locationName)) {
                    $location = DeviceLocation::firstOrCreate(
                        ['name' => $locationName],
                        ['is_active' => true]
                    );
                    $locationId = $location->id;
                } else {
                    $firstLoc = DeviceLocation::active()->first();
                    $locationId = $firstLoc?->id;
                }

                $positionDetail = trim($row['Position_Detail'] ?? $row['position_detail'] ?? '');

                // Find or create Rack if rackName is specified
                $rack = null;
                if (!empty($rackName)) {
                    $rackQuery = Rack::where('name', $rackName);
                    if ($locationId) {
                        $rackQuery->where('location_id', $locationId);
                    }
                    $rack = $rackQuery->first();

                    if (!$rack) {
                        $rack = Rack::create([
                            'name' => $rackName,
                            'location_id' => $locationId,
                            'position_detail' => $positionDetail ?: null,
                            'total_u_slots' => $totalU,
                        ]);
                        $createdRacks++;
                    } elseif (!empty($positionDetail) && empty($rack->position_detail)) {
                        $rack->update(['position_detail' => $positionDetail]);
                    }
                }

                // Optional Device creation (Rack or Off-Rack)
                if (!empty($deviceName)) {
                    $deviceTypeName = trim($row['Device_Type'] ?? $row['device_type'] ?? 'Server');
                    $deviceType = DeviceType::firstOrCreate(['name' => $deviceTypeName]);

                    $uPos = trim($row['U_Position'] ?? $row['u_position'] ?? '');
                    $uSize = (int) ($row['U_Size'] ?? $row['u_size'] ?? 1);
                    if ($uSize <= 0) {
                        $uSize = 1;
                    }

                    Device::create([
                        'device_name' => $deviceName,
                        'device_type_id' => $deviceType->id,
                        'location_id' => $locationId,
                        'rack_id' => $rack?->id,
                        'u_position' => $rack ? ($uPos ?: null) : null,
                        'u_size' => $uSize,
                        'management_ip' => trim($row['Management_IP'] ?? $row['management_ip'] ?? '') ?: null,
                        'service_ip' => trim($row['Service_IP'] ?? $row['service_ip'] ?? '') ?: null,
                        'status' => 'active',
                        'notes' => trim($row['Notes'] ?? $row['notes'] ?? '') ?: null,
                    ]);
                    $createdDevices++;
                }
            }

            DB::commit();

            Notification::make()
                ->title(__('Import Completed Successfully'))
                ->body(__("Imported :racks Racks and :devices Devices.", [
                    'racks' => $createdRacks,
                    'devices' => $createdDevices,
                ]))
                ->success()
                ->send();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Rack import failed: ' . $e->getMessage());

            Notification::make()
                ->title(__('Import Failed'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
