<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssignmentResource\Forms\AssignmentForm;
use App\Filament\Resources\AssignmentResource\Tables\AssignmentTable;
use App\Filament\Resources\ToolResource\Pages;
use App\Models\Assignment;
use App\Models\HardwareType;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;

class ToolResource extends Resource
{
    protected static ?string $model = Assignment::class;

    protected static ?string $slug = 'tools';

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return __('Tool / Equipment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Tools & Equipment');
    }

    public static function getNavigationLabel(): string
    {
        return __('Tools & Equipment');
    }

    public static function form(Form $form): Form
    {
        return AssignmentForm::make($form);
    }

    public static function table(Table $table): Table
    {
        return AssignmentTable::make($table, HardwareType::CATEGORY_TOOL);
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
            'index' => Pages\ListTools::route('/'),
            'create-hardware' => Pages\CreateTool::route('/create'),
            'view' => Pages\ViewTool::route('/{record}'),
            'edit' => Pages\EditTool::route('/{record}/edit'),
        ];
    }
}
