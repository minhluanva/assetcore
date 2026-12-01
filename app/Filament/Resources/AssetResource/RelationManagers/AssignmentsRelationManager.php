<?php

namespace App\Filament\Resources\AssetResource\RelationManagers;

use App\Models\Assignment;
use App\Models\AssignmentStatus;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'assignments';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('employee_id')
                    ->label(__('User'))
                    ->placeholder(__('Search by Mã NV, name or department'))
                    ->searchable()
                    ->getSearchResultsUsing(function (string $search) {
                        return User::searchByTerm($search)
                            ->get()
                            ->mapWithKeys(function ($user) {
                                return [$user->manv => User::toSelectOption($user)];
                            })
                            ->toArray();
                    })
                    ->getOptionLabelUsing(function ($value) {
                        $user = User::where('manv', $value)->first();
                        return $user ? User::toSelectOption($user) : null;
                    })
                    ->nullable(),
                Forms\Components\TextInput::make('assigned_department')
                    ->label(__('Assigned Department'))
                    ->datalist(fn () => \App\Filament\Resources\AssetResource\Forms\CommonFormComponents::getDepartmentDatalistOptions()),
                Forms\Components\TextInput::make('assigned_location')
                    ->label(__('Area / Position / Line')),
                Forms\Components\Select::make('assignment_status')
                    ->label(__('Assignment Status'))
                    ->options(AssignmentStatus::all()->pluck('assignment_status', 'id')->toArray())
                    ->default('1')
                    ->nullable(),
                Forms\Components\TextInput::make('assigned_department')
                    ->label(__('Assigned Department'))
                    ->datalist(fn () => \App\Filament\Resources\AssetResource\Forms\CommonFormComponents::getDepartmentDatalistOptions()),
                Forms\Components\TextInput::make('assigned_location')
                    ->label(__('Area / Position / Line')),
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\DatePicker::make('start_date')
                            ->label(__('Start Date'))
                            ->native(false)
                            ->displayFormat(__('date_format'))
                            ->closeOnDateSelection()
                            ->nullable(),
                Forms\Components\TextInput::make('assigned_department')
                    ->label(__('Assigned Department'))
                    ->datalist(fn () => \App\Filament\Resources\AssetResource\Forms\CommonFormComponents::getDepartmentDatalistOptions()),
                Forms\Components\TextInput::make('assigned_location')
                    ->label(__('Area / Position / Line')),
                        Forms\Components\DatePicker::make('end_date')
                            ->label(__('End Date'))
                            ->native(false)
                            ->displayFormat(__('date_format'))
                            ->closeOnDateSelection(),
                    ])
                    ->columns(2),
            ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Map employee_id (contains manv) to employee_id for database
        // employee_id field contains manv value, which will be saved to employee_id column
        return $data;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Map employee_id (contains manv) back for form display
        if (isset($data['employee_id'])) {
            // employee_id in database contains manv, use it directly
        }
        return $data;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label(__('Assignment ID'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.manv')
                    ->label(__('Employee ID'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('display_holder')
                    ->label(__('Name / Area'))
                    ->getStateUsing(fn (Assignment $record) => $record->display_holder ?? __('N/A'))
                    ->searchable(query: function ($query, string $search) {
                        return $query->whereHas('user', fn ($q) => $q->searchByTerm($search))
                            ->orWhere('assigned_department', 'like', "%{$search}%")
                            ->orWhere('assigned_location', 'like', "%{$search}%");
                    }),
                Tables\Columns\TextColumn::make('display_department')
                    ->label(__('Department'))
                    ->getStateUsing(fn (Assignment $record) => $record->display_department ?? __('N/A')),
                Tables\Columns\TextColumn::make('user.email')
                    ->label(__('Email'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status.assignment_status')
                    ->label(__('Assignment Status'))
                    ->sortable()
                    ->searchable()
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => __($state))
                    ->color(fn(string $state): string => match ($state) {
                        "Active" => "success",
                        "Pending Approval" => "pending",
                        "Pending Return" => "warning",
                        "In Transfer" => "primary",
                        "Transferred" => "success",
                        "Declined" => "danger",
                        "Inactive" => "gray",
                        'Unknown' => 'gray',
                        'Asset Sold' => 'success',
                        'Option to Buy' => 'primary',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(__('Start Date'))
                    ->date(__('date_format'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(__('End Date'))
                    ->date(__('date_format'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('remarks')
                    ->label(__('Remarks'))
                    ->limit(30)
                    ->tooltip(fn(Assignment $record): string => $record->remarks ?? '')
                    ->toggleable(isToggledHiddenByDefault: true),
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
                Tables\Filters\SelectFilter::make('assignment_status')
                    ->label(__('Assignment Status'))
                    ->relationship('status', 'assignment_status')
                    ->multiple(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('start_date', 'desc');
    }
}
