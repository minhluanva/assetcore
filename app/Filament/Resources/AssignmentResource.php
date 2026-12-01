<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssignmentResource\Forms\AssignmentForm;
use App\Filament\Resources\AssignmentResource\Pages;
use App\Filament\Resources\AssignmentResource\Tables\AssignmentTable;
use App\Models\Assignment;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;

class AssignmentResource extends Resource
{
    protected static ?string $model = Assignment::class;

    protected static ?string $navigationIcon = 'heroicon-o-computer-desktop';

    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return __('Computer');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Computers');
    }

    public static function getNavigationLabel(): string
    {
        return __('Computers');
    }

    public static function form(Form $form): Form
    {
        return AssignmentForm::make($form);
    }

    public static function table(Table $table): Table
    {
        return AssignmentTable::make($table);
    }

    public static function getWidgets(): array
    {
        return [
            \App\Filament\Widgets\BitlockerStatsOverview::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssignments::route('/'),
            'create' => Pages\CreateAssignment::route('/create'),
            'create-hardware' => Pages\CreateHardwareAssignment::route('/create-hardware'),
            'view' => Pages\ViewAssignment::route('/{record}'),
            'edit' => Pages\EditAssignment::route('/{record}/edit'),
        ];
    }
}
