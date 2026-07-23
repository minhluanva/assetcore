<?php

namespace App\Filament\Widgets;

use App\Models\Assignment;
use App\Models\AssignmentStatus;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class PendingAssignments extends BaseWidget
{
    protected static ?string $model = Assignment::class;
    protected static ?string $pollingInterval = null;
    protected static bool $isLazy = true;

    protected int | string | array $columnSpan = 'half';

    protected static ?string $heading = 'Assets To Approve by Employees';
    
    public function getHeading(): string
    {
        return __('Assets To Approve by Employees');
    }

    protected static ?int $sort = 2;

    protected function getTableQuery(): Builder
    {
        $pendingStatusId = AssignmentStatus::findByEnglishNameCached('Pending Approval')?->id;

        return Assignment::query()
            ->with([
                'employee',
                'status',
                'asset' => function (Builder $query) {
                    $query->withoutEagerLoads()->with(['model.brand']);
                },
            ])
            ->where('assignment_status', $pendingStatusId);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label(__('ID'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('employee.id_num')
                    ->label(__("Emp ID"))
                    ->url(fn(Assignment $record): string => route('filament.admin.resources.employees.view', ['record' => $record->employee->id_num]))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label(__('Employee'))
                    ->url(fn(Assignment $record): string => route('filament.admin.resources.employees.view', ['record' => $record->employee->id_num])),
                Tables\Columns\TextColumn::make('asset.id')
                    ->label(__('Asset ID'))
                    ->url(fn(Assignment $record): string => route('filament.admin.resources.assets.view', ['record' => $record->asset_id]))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('asset.Asset_Code')
                    ->label(__('Asset Code'))
                    ->url(fn(Assignment $record): string => route('filament.admin.resources.assets.view', ['record' => $record->asset_id]))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('asset.asset')
                    ->label(__('Asset'))
                    ->url(fn(Assignment $record): string => route('filament.admin.resources.assets.view', ['record' => $record->asset_id])),
                Tables\Columns\TextColumn::make('status.assignment_status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        "Active" => "success",
                        "Pending Approval" => "pending",
                        "Pending Return" => "warning",
                        "In Transfer" => "primary",
                        "Transferred" => "success",
                        "Declined" => "danger",
                        'Unknown' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => __($state)),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(__('Start Date'))
                    ->date()
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(__('End Date'))
                    ->date()
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // Add any filters if needed
            ])
            ->actions([
                // Add any actions if needed
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    //
                ]),
            ])
            ->defaultSort('id', 'desc');
    }
}
