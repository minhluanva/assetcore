<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProjectorResource\Pages;
use App\Models\NetworkInfrastructure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProjectorResource extends Resource
{
    protected static ?string $model = NetworkInfrastructure::class;

    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-bar';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('Infrastructure');
    }

    public static function getModelLabel(): string
    {
        return __('Projector');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Projectors');
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) NetworkInfrastructure::getCategoryCountCached('projector');
    }

    /**
     * Scope all queries to only show Projector category.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('location')->where('category', 'projector');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Basic Information'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('Projector Name'))
                            ->placeholder('e.g. Máy chiếu Sony VPL-DX270, Máy chiếu Epson EB-E01')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('asset_code')
                            ->label(__('Asset Code'))
                            ->placeholder('e.g. 20161102-03, CCDC5151, TS0407'),
                        Forms\Components\Select::make('status')
                            ->label(__('Status'))
                            ->options([
                                'active'      => __('Active'),
                                'inactive'    => __('Inactive'),
                                'maintenance' => __('Maintenance'),
                            ])
                            ->default('active')
                            ->required(),
                        Forms\Components\Select::make('owner')
                            ->label(__('Owner / Condition'))
                            ->options([
                                'company' => __('Company'),
                                'rent'    => __('Rent'),
                            ])
                            ->default('company')
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make(__('Location & Notes'))
                    ->schema([
                        \App\Filament\Support\InfrastructureFactoryHelper::getLocationFormField(),
                        Forms\Components\Select::make('area')
                            ->label(__('Location'))
                            ->options(function () {
                                $existing = NetworkInfrastructure::whereNotNull('area')
                                    ->distinct()
                                    ->pluck('area', 'area')
                                    ->toArray();

                                $predefined = [
                                    'Big room'   => 'Big room',
                                    'Guest room' => 'Guest room',
                                    'Small room' => 'Small room',
                                    'Carseat'    => 'Carseat',
                                    'IS'         => 'IS',
                                ];

                                return array_merge($predefined, $existing);
                            })
                            ->searchable()
                            ->nullable()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('area')
                                    ->label(__('New Area Name'))
                                    ->required(),
                            ])
                            ->createOptionUsing(fn (array $data) => $data['area']),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('Notes'))
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Hidden::make('category')
                    ->default('projector'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('index')
                    ->label(__('No.1'))
                    ->rowIndex(),
                \App\Filament\Support\InfrastructureFactoryHelper::getLocationColumn(),
                Tables\Columns\TextColumn::make('asset_code')
                    ->label(__('Asset Code'))
                    ->searchable()
                    ->sortable()
                    ->placeholder('N/A')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active'      => 'success',
                        'inactive'    => 'gray',
                        'maintenance' => 'warning',
                        default       => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active'      => __('Active'),
                        'inactive'    => __('Inactive'),
                        'maintenance' => __('Maintenance'),
                        default       => $state,
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->wrap(),
                Tables\Columns\TextColumn::make('area')
                    ->label(__('Location'))
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable()
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('owner')
                    ->label(__('Condition'))
                    ->badge()
                    ->color(fn (?string $state): string => match (strtolower($state ?? 'company')) {
                        'rent'    => 'warning',
                        default   => 'success',
                    })
                    ->formatStateUsing(fn (?string $state): string => match (strtolower($state ?? 'company')) {
                        'rent'    => __('Rent'),
                        default   => __('Company'),
                    })
                    ->sortable(),
            ])
            ->filters([
                \App\Filament\Support\InfrastructureFactoryHelper::getLocationFilter(),
                Tables\Filters\SelectFilter::make('area')
                    ->label(__('Location'))
                    ->options(function () {
                        return NetworkInfrastructure::projector()
                            ->whereNotNull('area')
                            ->distinct()
                            ->pluck('area', 'area')
                            ->toArray();
                    })
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('owner')
                    ->label(__('Condition'))
                    ->options([
                        'company' => __('Company'),
                        'rent'    => __('Rent'),
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'active'      => __('Active'),
                        'inactive'    => __('Inactive'),
                        'maintenance' => __('Maintenance'),
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    \App\Filament\Support\InfrastructureFactoryHelper::getMoveToFactoryBulkAction(),
                    Tables\Actions\BulkAction::make('export_excel')
                        ->label(__('Export Selected Excel'))
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            return \Maatwebsite\Excel\Facades\Excel::download(
                                new \App\Exports\ProjectorExport($records),
                                'projectors_selected_' . now()->format('Y_m_d_His') . '.xlsx'
                            );
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->deselectAllRecordsWhenFiltered(false)
            ->defaultSort('id', 'asc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListProjectors::route('/'),
            'create' => Pages\CreateProjector::route('/create'),
            'edit'   => Pages\EditProjector::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();
        if (!$user) return false;
        if ($user->hasRole('super_admin') || $user->hasRole('admin') || ($user->is_admin ?? false)) {
            return true;
        }
        return $user->can('view_any_projector') || $user->can('view_any_wifi::access::point');
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();
        if (!$user) return false;
        if ($user->hasRole('super_admin') || $user->hasRole('admin') || ($user->is_admin ?? false)) {
            return true;
        }
        return $user->can('create_projector') || $user->can('create_wifi::access::point');
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        $user = auth()->user();
        if (!$user) return false;
        if ($user->hasRole('super_admin') || $user->hasRole('admin') || ($user->is_admin ?? false)) {
            return true;
        }
        return $user->can('update_projector') || $user->can('update_wifi::access::point');
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        $user = auth()->user();
        if (!$user) return false;
        if ($user->hasRole('super_admin') || $user->hasRole('admin') || ($user->is_admin ?? false)) {
            return true;
        }
        return $user->can('delete_projector') || $user->can('delete_wifi::access::point');
    }
}
