<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\NetworkInfrastructure;

class PrinterAndProjectorSeeder extends Seeder
{
    public function run(): void
    {
        // First delete existing printers and projectors to re-seed fresh matching Excel
        NetworkInfrastructure::whereIn('category', ['printer', 'projector'])->delete();

        $printers = [
            ['asset_code' => 'TS0313', 'connection' => '', 'status' => 'active', 'name' => 'Máy in nhãn mã vạch SATO(Model: CL4NX) 305dpi_HD0004079', 'area' => 'Carseat', 'owner' => 'company'],
            ['asset_code' => 'TS0429', 'connection' => '', 'status' => 'active', 'name' => 'Máy in nhãn mã vạch SATO, phần mềm Powerforms (CL4NX Plus)_HD0002994,3096,3189,3194,3048,3195', 'area' => 'Carseat', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => 'USB', 'status' => 'active', 'name' => 'Máy in Canon 2900', 'area' => 'Carseat', 'owner' => 'company'],
            ['asset_code' => 'TS0459', 'connection' => '', 'status' => 'active', 'name' => 'Máy in nhãn mã vạch SATO (Model: CL4NX) Plus 350dpi_HD1752', 'area' => 'Airbag', 'owner' => 'company'],
            ['asset_code' => 'TS0391', 'connection' => '', 'status' => 'active', 'name' => 'Máy in nhãn mã vạch SATO (Model: CL4NX) 305dpi_HD0003118', 'area' => 'Airbag', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => 'USB', 'status' => 'active', 'name' => 'Máy in Canon LBP6230DN', 'area' => 'Airbag', 'owner' => 'company'],
            ['asset_code' => '20210306', 'connection' => '192.168.12.7', 'status' => 'active', 'name' => 'Máy in Canon (Serial:MF445DW)_HD0000127', 'area' => 'Airbag', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => '192.168.12.5', 'status' => 'active', 'name' => 'Máy in Canon MF244DW', 'area' => 'Warehouse(thành phẩm)', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => 'USB', 'status' => 'active', 'name' => 'Máy in Canon 2900', 'area' => 'Warehouse(thành phẩm)', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => 'USB', 'status' => 'active', 'name' => 'Máy in Canon 2900', 'area' => 'Warehouse(nguyên liệu)', 'owner' => 'company'],
            ['asset_code' => '20250713', 'connection' => '192.168.12.2', 'status' => 'active', 'name' => 'Máy in Brother DCP-B7640DW_HD00001561', 'area' => 'Warehouse(nguyên liệu)', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => 'USB', 'status' => 'active', 'name' => 'Máy in Canon LBP6230DN', 'area' => 'Warehouse(nguyên liệu)', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => 'USB', 'status' => 'active', 'name' => 'Máy in Canon 2900', 'area' => 'Maintenance', 'owner' => 'company'],
            ['asset_code' => '20200310', 'connection' => '192.168.12.18', 'status' => 'active', 'name' => 'Máy in laser MFP M281FDN-T6B81A_HD0000337', 'area' => 'MIC', 'owner' => 'company'],
            ['asset_code' => '20201103', 'connection' => '', 'status' => 'active', 'name' => 'Máy in nhãn Brother PT-E850TKW_HD0000359', 'area' => 'MIC', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => '192.168.14.13', 'status' => 'active', 'name' => 'Máy in Canon 214DW', 'area' => 'ACCOUNTING', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => '', 'status' => 'active', 'name' => 'Máy in HP455', 'area' => 'HR', 'owner' => 'company'],
            ['asset_code' => 'TS0342', 'connection' => '192.168.14.10', 'status' => 'active', 'name' => 'Máy photocopy màu Fuji Xerox DocuCentre VI-C2271_HD0004404', 'area' => 'Armcuff', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => 'USB', 'status' => 'active', 'name' => 'Máy in Canon 2900', 'area' => 'Armcuff(QC)', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => 'USB', 'status' => 'active', 'name' => 'Máy in Canon 2900', 'area' => 'Armcuff(hàn)', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => '192.168.12.253', 'status' => 'active', 'name' => 'Máy photocopy màu Fuji Xerox DocuCentre ApeosPort-V C5576', 'area' => 'Armcuff(sản xuất)', 'owner' => 'company'],
            ['asset_code' => 'TS0190', 'connection' => '', 'status' => 'inactive', 'name' => 'Máy in nhãn mã vạch SATO (Model:CL408e)_HD0000360', 'area' => 'IS', 'owner' => 'company'],
            ['asset_code' => '20221102', 'connection' => '', 'status' => 'inactive', 'name' => 'Máy in đa chức năng HP LaserJet MFP M440dn (8AF47A)_HD00001414', 'area' => 'IS', 'owner' => 'company'],
            ['asset_code' => '20200702', 'connection' => '', 'status' => 'inactive', 'name' => 'Máy in Canon (Serial: MF426DW)_HD0000766', 'area' => 'IS', 'owner' => 'company'],
            ['asset_code' => '', 'connection' => '192.168.14.11', 'status' => 'active', 'name' => 'Máy in Ricoh MP C4504ex', 'area' => 'HeadOffice', 'owner' => 'rent'],
            ['asset_code' => '', 'connection' => '192.168.14.211', 'status' => 'active', 'name' => 'Máy in LANIER MP C4504', 'area' => 'Carseat+Airbag', 'owner' => 'rent'],
            ['asset_code' => '', 'connection' => '192.168.12.254', 'status' => 'active', 'name' => 'Máy in Ricoh IM C4500', 'area' => 'Airbag', 'owner' => 'rent'],
            ['asset_code' => '', 'connection' => '192.168.12.250', 'status' => 'active', 'name' => 'Máy in Ricoh MP 3055', 'area' => 'Carseat', 'owner' => 'rent'],
        ];

        foreach ($printers as $p) {
            NetworkInfrastructure::create([
                'category'   => 'printer',
                'name'       => $p['name'],
                'asset_code' => $p['asset_code'],
                'connection' => $p['connection'],
                'ip_address' => filter_var($p['connection'], FILTER_VALIDATE_IP) ? $p['connection'] : null,
                'status'     => $p['status'],
                'area'       => $p['area'],
                'owner'      => $p['owner'],
            ]);
        }

        $projectors = [
            ['asset_code' => '20161102-03', 'status' => 'active', 'name' => 'Máy chiếu Sony VPL-DX270_HD0000443', 'area' => 'Big room', 'owner' => 'company'],
            ['asset_code' => 'CCDC5151', 'status' => 'active', 'name' => 'Máy chiếu sony VPL-DX147_HD0027606', 'area' => 'Big room', 'owner' => 'company'],
            ['asset_code' => 'TS0407', 'status' => 'active', 'name' => 'Máy chiếu Sony VLP-CH370+màn chiếu điện 180inch_HD0004874', 'area' => 'Guest room', 'owner' => 'company'],
            ['asset_code' => '20230203', 'status' => 'active', 'name' => 'Máy chiếu ảnh hiệu Epson EB-E01 (NEW PRJ)_HD0000239', 'area' => 'Small room', 'owner' => 'company'],
            ['asset_code' => 'TS0093', 'status' => 'active', 'name' => 'Máy chiếu Sony VPL - ES7_HD0032100', 'area' => 'Carseat', 'owner' => 'company'],
            ['asset_code' => '20171106', 'status' => 'inactive', 'name' => 'Máy chiếu Sony VP EX270_HD0000160', 'area' => 'IS', 'owner' => 'company'],
        ];

        foreach ($projectors as $prj) {
            NetworkInfrastructure::create([
                'category'   => 'projector',
                'name'       => $prj['name'],
                'asset_code' => $prj['asset_code'],
                'status'     => $prj['status'],
                'area'       => $prj['area'],
                'owner'      => $prj['owner'],
            ]);
        }
    }
}
