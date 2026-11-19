<?php

namespace App\Filament\Resources\AssetResource\RelationManagers;

use App\Models\Assignment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class EmployeeAssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'assignments';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
            Forms\Components\Select::make('employee_id')
                ->label(__('Employee'))
                ->placeholder(__('Select from registered employees'))
                ->relationship('employee', 'id')
                ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->id} {$record->name}")
                ->preload()
                ->searchable()
                ->required(),
            Forms\Components\Select::make('assignment_status')
                ->label(__('Assignment Status'))
                ->options(AssignmentStatus::all()->pluck('assignment_status', 'id')->toArray())
                ->default('1')
                ->required()
                ->columnSpan(1),
            Forms\Components\Group::make()
                ->schema([
                    Forms\Components\DatePicker::make('start_date')
                        ->label(__('Start Date'))
                        ->native()
                        ->closeOnDateSelection()
                        ->required(),
                    Forms\Components\DatePicker::make('end_date')
                        ->label(__('End Date'))
                        ->native()
                        ->closeOnDateSelection(),
                ])
                ->columns(2) // Specify two columns for the group
                ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['status', 'asset.model.brand']))
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label(__('ID'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('asset.id')
                    ->label(__('Asset ID'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('asset.brand')
                    ->label(__('Asset'))
                    ->sortable()
                    ->searchable()
                    ->getStateUsing(function (Assignment $record): string {
                        $asset = $record->asset;
                        if (!$asset) return __('N/A');
                        $brand = $asset->model?->brand?->name ?? __('Unknown Brand');
                        // For software, only show brand
                        if ($asset->asset_type === 'software') {
                            return $brand;
                        }
                        // For hardware/peripherals, show brand + model
                        $model = $asset->model?->name ?? __('Unknown Model');
                        return "{$brand} {$model}";
                    })
                    ->url(fn (Assignment $record): string => route('filament.admin.resources.assets.view', ['record' => $record->asset_id])),
                Tables\Columns\TextColumn::make('status.assignment_status')
                    ->label(__('Assignment Status'))
                    ->sortable()
                    ->searchable()
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Active' => 'success',
                        'Inactive' => 'primary',
                        'In Transfer' => 'warning',
                        'Pending' => 'warning',
                        'Unknown' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(__('Start Date'))
                    ->date()
                    ->searchable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(__('End Date'))
                    ->date()
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('Updated At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('assignments.id', 'desc');
    }
}
