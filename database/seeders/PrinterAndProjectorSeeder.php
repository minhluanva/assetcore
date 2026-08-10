<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\NetworkInfrastructure;

class PrinterAndProjectorSeeder extends Seeder
{
    public function run(): void
    {
        $printers = [
            [
                'category' => 'printer',
                'name' => 'Máy in nhãn mã vạch SATO (Model: CL4NX) 305dpi_HD0004079',
                'asset_code' => 'TS0313',
                'connection' => '',
                'status' => 'active',
                'area' => 'Carseat',
                'owner' => 'company',
            ],
            [
                'category' => 'printer',
                'name' => 'Máy in nhãn mã vạch SATO, phần mềm Powerforms (CL4NX Plus)_HD0002994',
                'asset_code' => 'TS0429',
                'connection' => '',
                'status' => 'active',
                'area' => 'Carseat',
                'owner' => 'company',
            ],
            [
                'category' => 'printer',
                'name' => 'Máy in Canon 2900',
                'asset_code' => '',
                'connection' => 'USB',
                'status' => 'active',
                'area' => 'Carseat',
                'owner' => 'company',
            ],
            [
                'category' => 'printer',
                'name' => 'Máy in nhãn mã vạch SATO (Model: CL4NX) Plus 350dpi_HD1752',
                'asset_code' => 'TS0459',
                'connection' => '',
                'status' => 'active',
                'area' => 'Airbag',
                'owner' => 'company',
            ],
            [
                'category' => 'printer',
                'name' => 'Máy in Canon (Serial: MF445DW)_HD0000127',
                'asset_code' => '20210306',
                'connection' => '192.168.12.7',
                'status' => 'active',
                'area' => 'Airbag',
                'owner' => 'company',
            ],
            [
                'category' => 'printer',
                'name' => 'Máy in Canon MF244DW',
                'asset_code' => '',
                'connection' => '192.168.12.5',
                'status' => 'active',
                'area' => 'Warehouse(thành phẩm)',
                'owner' => 'company',
            ],
            [
                'category' => 'printer',
                'name' => 'Máy photocopy màu Fuji Xerox DocuCentre VI-C2271_HD0004404',
                'asset_code' => 'TS0342',
                'connection' => '192.168.14.10',
                'status' => 'active',
                'area' => 'Armcuff',
                'owner' => 'company',
            ],
            [
                'category' => 'printer',
                'name' => 'Máy in Ricoh MP C4504ex',
                'asset_code' => '',
                'connection' => '192.168.14.11',
                'status' => 'active',
                'area' => 'HeadOffice',
                'owner' => 'rent',
            ],
            [
                'category' => 'printer',
                'name' => 'Máy in LANIER MP C4504',
                'asset_code' => '',
                'connection' => '192.168.14.211',
                'status' => 'active',
                'area' => 'Carseat+Airbag',
                'owner' => 'rent',
            ],
        ];

        foreach ($printers as $printerData) {
            NetworkInfrastructure::updateOrCreate(
                ['name' => $printerData['name'], 'category' => 'printer'],
                $printerData
            );
        }

        $projectors = [
            [
                'category' => 'projector',
                'name' => 'Máy chiếu Sony VPL-DX270_HD0000443',
                'asset_code' => '20161102-03',
                'status' => 'active',
                'area' => 'Big room',
                'owner' => 'company',
            ],
            [
                'category' => 'projector',
                'name' => 'Máy chiếu sony VPL-DX147_HD0027606',
                'asset_code' => 'CCDC5151',
                'status' => 'active',
                'area' => 'Big room',
                'owner' => 'company',
            ],
            [
                'category' => 'projector',
                'name' => 'Máy chiếu Sony VLP-CH370+màn chiếu điện 180inch_HD0004874',
                'asset_code' => 'TS0407',
                'status' => 'active',
                'area' => 'Guest room',
                'owner' => 'company',
            ],
            [
                'category' => 'projector',
                'name' => 'Máy chiếu ảnh hiệu Epson EB-E01 (NEW PRJ)_HD0000239',
                'asset_code' => '20230203',
                'status' => 'active',
                'area' => 'Small room',
                'owner' => 'company',
            ],
        ];

        foreach ($projectors as $projectorData) {
            NetworkInfrastructure::updateOrCreate(
                ['name' => $projectorData['name'], 'category' => 'projector'],
                $projectorData
            );
        }
    }
}
