<?php

namespace App\Http\Controllers;

use App\Filament\Resources\AssetResource;
use App\Models\Asset;
use Carbon\Carbon;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;

class AssetQrLabelController extends Controller
{
    public function print(Request $request)
    {
        $rawIds = $request->query('ids', '');
        $ids = array_values(array_unique(array_filter(
            array_map('intval', is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds))
        )));

        abort_if(empty($ids), 404, 'No assets selected for QR label printing.');

        $assets = Asset::with(['hardware', 'peripherals', 'lifecycle'])
            ->whereIn('id', $ids)
            ->orderByRaw('FIELD(id, ' . implode(',', $ids) . ')')
            ->get();

        abort_if($assets->isEmpty(), 404, 'Assets not found.');

        $size = in_array($request->query('size'), ['40x25', '50x30', '60x35', 'a4'], true)
            ? $request->query('size')
            : '50x30';

        $qrMode = in_array($request->query('qr_mode'), ['url', 'code'], true)
            ? $request->query('qr_mode')
            : 'url';

        $customDate = trim((string) $request->query('inventory_date', ''));

        $qrOptions = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'eccLevel' => EccLevel::L,
            'addQuietzone' => true,
            'quietzoneSize' => 1,
            'drawLightModules' => false,
            'svgAddXmlHeader' => false,
        ]);

        $labels = $assets->map(function (Asset $asset) use ($qrOptions, $qrMode, $customDate) {
            $isCode = $asset->hardware?->IS_Code
                ?? $asset->peripherals?->IS_Code
                ?? ('ID-' . $asset->id);
            $assetCode = $asset->Asset_Code ?: 'N/A';

            if ($customDate !== '') {
                $inventoryDate = $customDate;
            } elseif ($asset->lifecycle?->acquisition_date) {
                $inventoryDate = Carbon::parse($asset->lifecycle->acquisition_date)->format('j/n/Y');
            } elseif ($asset->created_at) {
                $inventoryDate = $asset->created_at->format('j/n/Y');
            } else {
                $inventoryDate = now()->format('j/n/Y');
            }

            $qrPayload = $qrMode === 'code'
                ? "IS: {$isCode}\nAsset: {$assetCode}\nDate: {$inventoryDate}"
                : route('assets.qr-redirect', ['asset' => $asset->id]);

            // IMPORTANT: Always instantiate a fresh QRCode per label so segments never accumulate!
            $qrSvg = (new QRCode($qrOptions))->render($qrPayload);

            return [
                'id' => $asset->id,
                'is_code' => $isCode,
                'asset_code' => $assetCode,
                'inventory_date' => $inventoryDate,
                'qr_svg' => $qrSvg,
            ];
        })->all();

        \App\Models\AssetAuditLog::record(
            'qr_printed',
            __('Printed :count QR label(s) (:size)', ['count' => count($labels), 'size' => $size]),
            count($ids) === 1 ? $ids[0] : null,
            null,
            ['asset_ids' => $ids, 'size' => $size, 'qr_mode' => $qrMode]
        );

        return view('assets.qr-labels', [
            'labels' => $labels,
            'idsParam' => implode(',', $ids),
            'size' => $size,
            'qrMode' => $qrMode,
            'customDate' => $customDate,
        ]);
    }
}
