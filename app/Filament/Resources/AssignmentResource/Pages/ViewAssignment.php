<?php

namespace App\Filament\Resources\AssignmentResource\Pages;

use App\Filament\Resources\AssignmentResource;
use App\Models\Asset;
use App\Models\AssetStatus;
use App\Models\Assignment;
use App\Models\Purchase;
use App\Models\Lifecycle;
use App\Models\Vendor;
use App\Models\AssignmentStatus;
use App\Models\Employee;
use App\Models\HardwareType;
use App\Models\SoftwareType;
use App\Models\LicenseType;
use App\Models\PeripheralType;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Support\Facades\Log;
use Filament\Forms\Components\DateTimeEntry;
use Filament\Infolists\Components\Group;
use Illuminate\Support\Carbon;
use Filament\Support\Enums\FontWeight;

class ViewAssignment extends \App\Filament\Resources\AssetResource\Pages\ViewAsset
{
    protected static string $resource = AssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('print_qr_label')
                ->label(__('Print QR Label'))
                ->icon('heroicon-o-qr-code')
                ->color('info')
                ->url(fn () => route('assets.print-qr-labels', ['ids' => $this->record->id]))
                ->openUrlInNewTab(),
            Actions\EditAction::make()
                ->url(fn () => static::getResource()::getUrl('edit', [
                    'record' => 'asset_' . $this->record->id,
                ])),
        ];
    }

    protected function resolveRecord($key): \Illuminate\Database\Eloquent\Model
    {
        if (str_starts_with($key, 'asset_')) {
            return \App\Models\Asset::findOrFail(str_replace('asset_', '', $key));
        }

        $assignment = \App\Models\Assignment::findOrFail($key);
        return $assignment->asset;
    }
}
