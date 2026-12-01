<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Models\Role;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    public static function getModelLabel(): string
    {
        return __('User');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Users');
    }

    public static function getNavigationLabel(): string
    {
        return __('Users');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Security');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make()
                    ->columns(1)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label(__('Email'))
                            ->email()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('password')
                            ->label(__('Password'))
                            ->password()
                            ->dehydrateStateUsing(fn($state) => Hash::make($state))
                            ->dehydrated(fn($state) => filled($state))
                            ->required(fn(string $context): bool => $context === 'create'),
                        Forms\Components\TextInput::make('manv')
                            ->label(__('Employee ID'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\TextInput::make('id_num')
                            ->label(__('National ID'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('department')
                            ->label(__('Department'))
                            ->maxLength(255),
                        Forms\Components\Select::make('factory_id')
                            ->label(__('Factory / Location'))
                            ->options(fn () => \App\Models\DeviceLocation::getSelectOptions())
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Select::make('roles')
                            ->label(__('Roles'))
                            ->multiple()
                            ->relationship('roles', 'name')
                            ->preload()
                            ->required(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('manv')
                    ->label(__('Employee ID'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('Email'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('department')
                    ->label(__('Department'))
                    ->placeholder(__("N/A"))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('factory.name')
                    ->label(__('Factory'))
                    ->badge()
                    ->color('info')
                    ->placeholder(__('Unassigned'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('roles.name')
                    ->label(__('Roles'))
                    ->searchable()
                    ->sortable(),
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
                Tables\Filters\SelectFilter::make('factory_id')
                    ->label(__('Factory / Location'))
                    ->options(fn () => \App\Models\DeviceLocation::getSelectOptions())
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('department')
                    ->label(__('Department'))
                    ->options(fn () => User::whereNotNull('department')->where('department', '!=', '')->distinct()->orderBy('department')->pluck('department', 'department')->toArray())
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('roles')
                    ->relationship('roles', 'name')
                    ->preload()
                    ->multiple(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('move_to_factory')
                        ->label(__('Assign Factory'))
                        ->icon('heroicon-o-building-office-2')
                        ->color('primary')
                        ->deselectRecordsAfterCompletion()
                        ->form([
                            Forms\Components\Select::make('factory_id')
                                ->label(__('Factory / Location'))
                                ->options(fn () => \App\Models\DeviceLocation::getSelectOptions())
                                ->searchable()
                                ->preload()
                                ->required(),
                        ])
                        ->action(function (\Illuminate\Support\Collection $records, array $data): void {
                            $ids = $records->pluck('id')->filter()->values()->all();
                            if (empty($ids)) {
                                return;
                            }
                            User::whereIn('id', $ids)->update(['factory_id' => (int) $data['factory_id']]);
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->deferLoading();
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            // 'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
