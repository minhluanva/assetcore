<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssignmentResource\Forms\AssignmentForm;
use App\Filament\Resources\AssignmentResource\Tables\AssignmentTable;
use App\Filament\Resources\MonitorResource\Pages;
use App\Models\Assignment;
use App\Models\HardwareType;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;

class MonitorResource extends Resource
{
    protected static ?string $model = Assignment::class;

    protected static ?string $slug = 'monitors';

    protected static ?string $navigationIcon = 'heroicon-o-tv';

    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return __('Monitor');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Monitors');
    }

    public static function getNavigationLabel(): string
    {
        return __('Monitors');
    }

    public static function form(Form $form): Form
    {
        return AssignmentForm::make($form);
    }

    public static function table(Table $table): Table
    {
        return AssignmentTable::make($table, HardwareType::CATEGORY_MONITOR);
    }

    public static function getWidgets(): array
    {
        return [
            \App\Filament\Widgets\CategoryFactoryOverview::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMonitors::route('/'),
            'create-hardware' => Pages\CreateMonitor::route('/create'),
            'view' => Pages\ViewMonitor::route('/{record}'),
            'edit' => Pages\EditMonitor::route('/{record}/edit'),
        ];
    }
}
