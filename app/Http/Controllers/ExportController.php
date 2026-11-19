<?php

namespace App\Http\Controllers;

use App\Exports\AssignmentReportExport;
use App\Exports\AssetReportExport;
use App\Exports\EmployeeExport;
use App\Models\Handover;
use App\Services\HandoverExportService;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function exportAssignmentReport()
    {
        $filename = 'asset_assignment_report_' . date('Y-m-d_H-i-s') . '.xlsx';

        return Excel::download(new AssignmentReportExport(), $filename);
    }

    public function exportAssetReport()
    {
        $filename = 'asset_report_' . date('Y-m-d_H-i-s') . '.xlsx';

        return Excel::download(new AssetReportExport(), $filename);
    }

    public function exportEmployeeReport()
    {
        $filename = 'employees_export_' . date('Y-m-d_H-i-s') . '.xlsx';

        return Excel::download(new EmployeeExport(), $filename);
    }

    public function exportWifiApTemplate()
    {
        return Excel::download(new \App\Exports\WifiAccessPointTemplateExport(), 'wifi_access_point_template.xlsx');
    }

    public function exportCameraTemplate()
    {
        return Excel::download(new \App\Exports\CameraTemplateExport(), 'camera_template.xlsx');
    }

    public function exportPrinterTemplate()
    {
        return Excel::download(new \App\Exports\PrinterTemplateExport(), 'printer_template.xlsx');
    }

    public function exportProjectorTemplate()
    {
        return Excel::download(new \App\Exports\ProjectorTemplateExport(), 'projector_template.xlsx');
    }

    public function previewHandoverPdf(Handover $handover)
    {
        return $this->streamHandoverPdf($handover, true);
    }

    public function downloadHandoverPdf(Handover $handover)
    {
        return $this->streamHandoverPdf($handover, false);
    }

    protected function streamHandoverPdf(Handover $handover, bool $inline)
    {
        abort_unless(auth()->user()?->can('view', $handover), 403);

        $service = app(HandoverExportService::class);
        $filename = $service->filename($handover);
        $disposition = $inline ? 'inline' : 'attachment';

        return response($service->exportToPdf($handover), 200, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
        ]);
    }
}
