<?php

namespace App\Filament\Resources\ProjectorResource\Pages;

use App\Filament\Resources\ProjectorResource;
use App\Models\NetworkInfrastructure;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProjectors extends ListRecords
{
    protected static string $resource = ProjectorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('import_excel')
                ->label(__('Import Excel'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('warning')
                ->modalHeading(__('Import Projectors / Máy chiếu'))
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
                                <a href="' . route('export.projector-template') . '" target="_blank" wire:navigate.skip class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-blue-950 bg-blue-200/90 hover:bg-blue-300 dark:bg-blue-600 dark:text-white dark:hover:bg-blue-500 rounded-lg shadow-sm transition border border-blue-300/80 dark:border-blue-500">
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
                        ->required()
                        ->disk('local')
                        ->directory('imports'),
                ])
                ->action(function (array $data) {
                    $filePath = storage_path('app/' . $data['file']);

                    try {
                        \Maatwebsite\Excel\Facades\Excel::import(
                            new \App\Imports\ProjectorImport(),
                            $filePath
                        );

                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title(__('Import Successful'))
                            ->body(__('Projectors have been imported successfully.'))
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
                        new \App\Exports\ProjectorExport($records),
                        'projectors_' . now()->format('Y_m_d_His') . '.xlsx'
                    );
                }),

            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('All'))
                ->icon('heroicon-o-list-bullet')
                ->badge(NetworkInfrastructure::projector()->count()),

            'active' => Tab::make(__('Active'))
                ->icon('heroicon-o-check-circle')
                ->badge(NetworkInfrastructure::projector()->where('status', 'active')->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active')),

            'inactive' => Tab::make(__('Inactive'))
                ->icon('heroicon-o-x-circle')
                ->badge(NetworkInfrastructure::projector()->where('status', 'inactive')->count())
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inactive')),
        ];
    }
}
