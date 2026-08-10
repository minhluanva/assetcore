<?php

namespace App\Filament\Resources\CameraResource\Pages;

use App\Filament\Resources\CameraResource;
use App\Models\NetworkInfrastructure;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListCameras extends ListRecords
{
    protected static string $resource = CameraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('import_excel')
                ->label(__('Import Excel'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('warning')
                ->modalHeading(__('Import Cameras'))
                ->modalWidth('md')
                ->form([
                    Forms\Components\Placeholder::make('download_template_box')
                        ->hiddenLabel()
                        ->content(fn () => new \Illuminate\Support\HtmlString('
                            <div class="flex items-center justify-between p-3.5 mb-2 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-sm">
                                <div class="flex items-center gap-2.5 text-blue-950 dark:text-blue-100 font-medium">
                                    <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span>' . e(__('Need an Excel template?')) . '</span>
                                </div>
                                <a href="' . route('export.camera-template') . '" target="_blank" wire:navigate.skip class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-blue-950 bg-blue-200/90 hover:bg-blue-300 dark:bg-blue-600 dark:text-white dark:hover:bg-blue-500 rounded-lg shadow-sm transition border border-blue-300/80 dark:border-blue-500">
                                    <svg class="w-4 h-4 text-blue-900 dark:text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                    </svg>
                                    <span>' . e(__('Download Template')) . '</span>
                                </a>
                            </div>
                        ')),

                    Forms\Components\FileUpload::make('file')
                        ->label(__('Excel File'))
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                        ])
                        ->maxSize(1024000)
                        ->required()
                        ->disk('local')
                        ->directory('imports'),

                    Forms\Components\FileUpload::make('images')
                        ->label(__('Camera Photos Folder (.zip or photos)'))
                        ->acceptedFileTypes([
                            'application/zip',
                            'application/x-zip-compressed',
                            'multipart/x-zip',
                            'image/*',
                        ])
                        ->multiple()
                        ->maxSize(1024000)
                        ->disk('public')
                        ->directory('cameras')
                        ->preserveFilenames()
                        ->helperText(__('Upload a .zip file containing your folder of photos, or select multiple photos. Photos match automatically by Channel, Name, IP, or Excel column.')),
                ])
                ->action(function (array $data) {
                    $filePath = storage_path('app/' . $data['file']);
                    $uploadedImages = $data['images'] ?? [];
                    if (is_string($uploadedImages)) {
                        $uploadedImages = [$uploadedImages];
                    }

                    try {
                        \Maatwebsite\Excel\Facades\Excel::import(
                            new \App\Imports\CameraImport($uploadedImages, $filePath),
                            $filePath
                        );

                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title(__('Import Successful'))
                            ->body(__('Cameras have been imported successfully.'))
                            ->send();
                    } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
                        $failures = $e->failures();
                        $messages = [];
                        foreach ($failures as $failure) {
                            $messages[] = __('Row') . ' ' . $failure->row() . ': ' . implode(', ', $failure->errors());
                        }

                        \Filament\Notifications\Notification::make()
                            ->danger()
                            ->title(__('Import Failed'))
                            ->body(implode("\n", array_slice($messages, 0, 5)))
                            ->send();
                    } catch (\Exception $e) {
                        \Filament\Notifications\Notification::make()
                            ->danger()
                            ->title(__('Import Failed'))
                            ->body($e->getMessage())
                            ->send();
                    } finally {
                        if (file_exists($filePath)) {
                            unlink($filePath);
                        }
                    }
                }),

            Actions\Action::make('export_excel_all')
                ->label(__('Export Excel'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    $records = $this->getFilteredTableQuery()->get();
                    return \Maatwebsite\Excel\Facades\Excel::download(
                        new \App\Exports\CameraExport($records),
                        'cameras_' . now()->format('Y_m_d_His') . '.xlsx'
                    );
                }),

            Actions\Action::make('find_available_ips')
                ->label(__('Find Available IPs'))
                ->icon('heroicon-o-magnifying-glass-circle')
                ->color('info')
                ->modalHeading(__('Find Available IPs by VLAN'))
                ->modalWidth('2xl')
                ->form([
                    Forms\Components\Select::make('vlan_id')
                        ->label(__('Select VLAN / IP Range'))
                        ->options(function () {
                            $vlanMap = \App\Services\IpamService::getVlanSubnetMap();
                            $options = [];
                            foreach ($vlanMap as $vlan => $prefix) {
                                $options[$vlan] = "VLAN {$vlan} ({$prefix}x)";
                            }
                            return $options;
                        })
                        ->default(fn () => array_key_first(\App\Services\IpamService::getVlanSubnetMap()))
                        ->live(),

                    Forms\Components\Placeholder::make('ip_report')
                        ->hiddenLabel()
                        ->content(function ($get) {
                            $vlan = $get('vlan_id');
                            $vlanMap = \App\Services\IpamService::getVlanSubnetMap();
                            $prefix = $vlanMap[$vlan] ?? ($vlan && is_numeric($vlan) ? "192.168.{$vlan}." : '192.168.14.');
                            
                            $report = \App\Services\IpamService::getSubnetReport($prefix);
                            $nextFree = $report['next_free'];
                            $freeCount = $report['free_count'];
                            $usedCount = $report['used_count'];
                            
                            $availableIpsHtml = '';
                            $displayIps = array_slice($report['available_ips'], 0, 45);
                            foreach ($displayIps as $ip) {
                                $availableIpsHtml .= '<span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800">' . e($ip) . '</span>';
                            }
                            if (count($report['available_ips']) > 45) {
                                $availableIpsHtml .= '<span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400">+ ' . (count($report['available_ips']) - 45) . ' ' . e(__('Other IPs...')) . '</span>';
                            }

                            return new \Illuminate\Support\HtmlString('
                                <div class="space-y-4">
                                    <div class="grid grid-cols-3 gap-3">
                                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-800 text-center">
                                            <div class="text-xs text-gray-500 font-medium">' . e(__('Total IPs')) . '</div>
                                            <div class="text-lg font-bold text-gray-900 dark:text-gray-100">' . $report['total'] . '</div>
                                        </div>
                                        <div class="p-3 rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-900 text-center">
                                            <div class="text-xs text-red-600 dark:text-red-400 font-medium">' . e(__('Used')) . '</div>
                                            <div class="text-lg font-bold text-red-700 dark:text-red-300">' . $usedCount . '</div>
                                        </div>
                                        <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-900 text-center">
                                            <div class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">' . e(__('Available')) . '</div>
                                            <div class="text-lg font-bold text-emerald-700 dark:text-emerald-300">' . $freeCount . '</div>
                                        </div>
                                    </div>

                                    ' . ($nextFree ? '
                                    <div class="flex items-center justify-between p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-sm">
                                        <div class="flex items-center gap-2">
                                            <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                            </svg>
                                            <span class="font-medium text-emerald-950 dark:text-emerald-100">' . e(__('Next Available IP:')) . '</span>
                                            <strong class="text-base text-emerald-700 dark:text-emerald-300 font-mono">' . e($nextFree) . '</strong>
                                        </div>
                                    </div>
                                    ' : '') . '

                                    <div>
                                        <div class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-2">' . e(__('Available Unused IP List (')) . $prefix . 'x):</div>
                                        <div class="flex flex-wrap gap-1.5 max-h-48 overflow-y-auto p-2 bg-gray-50 dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800">
                                            ' . $availableIpsHtml . '
                                        </div>
                                    </div>
                                </div>
                            ');
                        }),
                ])
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('Close')),

            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('All'))
                ->icon('heroicon-o-list-bullet')
                ->badge(NetworkInfrastructure::camera()->count()),

            'active' => Tab::make(__('Active'))
                ->icon('heroicon-o-check-circle')
                ->badge(NetworkInfrastructure::camera()->where('status', 'active')->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active')),

            'inactive' => Tab::make(__('Inactive'))
                ->icon('heroicon-o-x-circle')
                ->badge(NetworkInfrastructure::camera()->where('status', 'inactive')->count())
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inactive')),

            'maintenance' => Tab::make(__('Maintenance'))
                ->icon('heroicon-o-wrench')
                ->badge(NetworkInfrastructure::camera()->where('status', 'maintenance')->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'maintenance')),
        ];
    }
}
