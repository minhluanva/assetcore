<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OptionToBuyResource\Pages;
use App\Models\OptionToBuy;
use App\Models\Assignment;
use App\Models\AssignmentStatus;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class OptionToBuyResource extends Resource
{
    protected static ?string $model = OptionToBuy::class;

    public static function getModelLabel(): string
    {
        return __('Option to Buy');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Option to Buy');
    }

    public static function getNavigationLabel(): string
    {
        return __('Option to Buy');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Manage Transactions');
    }

    protected static ?string $slug = "option-to-buy";

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('assignment_id')
                    ->label(__('Assignment ID'))
                    ->searchable()
                    ->getSearchResultsUsing(function (string $search) {
                        return Assignment::query()
                            ->where('id', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($q) use ($search) {
                                $q->where('name', 'like', "%{$search}%");
                            })
                            ->orWhereHas('asset', function ($q) use ($search) {
                                $q->where('Asset_Code', 'like', "%{$search}%");
                            })
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(function ($assignment) {
                                $employeeName = $assignment->user?->name ?? __('Unknown Employee');
                                $assetName = $assignment->asset?->Asset_Code ?? __('Unknown Asset');
                                return [$assignment->id => $assignment->id . ' - ' . $employeeName . ' - ' . $assetName];
                            });
                    })
                    ->getOptionLabelUsing(function ($value) {
                        $assignment = Assignment::find($value);
                        if (!$assignment) return null;
                        $employeeName = $assignment->user?->name ?? __('Unknown Employee');
                        $assetName = $assignment->asset?->Asset_Code ?? __('Unknown Asset');
                        return $assignment->id . ' - ' . $employeeName . ' - ' . $assetName;
                    })
                    ->required(),
                Forms\Components\TextInput::make('asset_cost')
                    ->required()
                    ->suffix(' VND')
                    ->numeric()
                    ->label(__('Asset Cost')),
                Forms\Components\Select::make('option_to_buy_status')
                    ->label(__('Status'))
                    ->options(AssignmentStatus::pluck('assignment_status', 'id'))
                    ->default(function () {
                        $assetSoldStatus = AssignmentStatus::findByEnglishName('Asset Sold');
                        return $assetSoldStatus ? $assetSoldStatus->id : null;
                    })
                    ->required()
                    ->searchable(),
                Forms\Components\FileUpload::make('document_path')
                    ->label(__('Attach Document'))
                    ->directory('option-to-buy-documents')
                    ->preserveFilenames()
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'])
                    ->maxSize(10240) // 10MB max size
                    ->disk('public') // Explicitly use public disk
                    ->visibility('public') // Set visibility to public
                    ->hint(__('Accepted file types: PDF, JPEG, PNG (Max: 10MB)'))
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label(__('ID'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('assignment.id')
                    ->label(__('Assignment ID'))
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('employee')
                    ->label(__('Employee'))
                    ->sortable()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('assignment.user', function (Builder $query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('manv', 'like', "%{$search}%");
                        });
                    })
                    ->getStateUsing(function (OptionToBuy $record): string {
                        $user = $record->assignment?->user;
                        if (!$user) return __('N/A');
                        return $user->name ?: __('N/A');
                    })
                    ->url(fn(OptionToBuy $record): ?string => $record->assignment?->user?->id
                        ? route('filament.admin.resources.users.edit', ['record' => $record->assignment->user->id])
                        : null
                    ),
                Tables\Columns\TextColumn::make('assignment.asset.Asset_Code')
                    ->label(__('Asset Code'))
                    ->sortable()
                    ->searchable()
                    ->placeholder(__('N/A'))
                    ->getStateUsing(function (OptionToBuy $record): ?string {
                        return $record->assignment?->asset?->Asset_Code ?? __('N/A');
                    }),
                Tables\Columns\TextColumn::make('asset')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('assignment', function (Builder $query) use ($search) {
                            $query->whereHas('asset', function (Builder $query) use ($search) {
                                $query->whereHas('model', function (Builder $query) use ($search) {
                                    $query->whereHas('brand', function (Builder $query) use ($search) {
                                        $query->whereRaw(
                                            "CONCAT(brands.name, ' ', models.name) LIKE ?",
                                            ["%{$search}%"]
                                        );
                                    });
                                });
                            });
                        });
                    })
                    ->getStateUsing(function (OptionToBuy $record): string {
                        $asset = $record->assignment?->asset ?? null;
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
                    ->url(fn(OptionToBuy $record): ?string => $record->assignment?->asset_id
                        ? route('filament.admin.resources.assets.view', ['record' => $record->assignment->asset_id])
                        : null
                    ),
                Tables\Columns\TextColumn::make('asset_cost')
                    ->label(__('Asset Cost'))
                    ->money('php')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('status.assignment_status')
                    ->label(__('Assignment Status'))
                    ->sortable()
                    ->searchable()
                    ->badge()
                    ->color(fn($record) => $record->status?->color?->getColor())
                    ->copyable()
                    ->copyMessage(__('Copied!'))
                    ->tooltip(__('Click to copy'))
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('document_path')
                    ->label(__('Document'))
                    ->formatStateUsing(fn($state) => $state ? __('Attached') : __('None'))
                    ->badge()
                    ->color(fn($state) => $state ? 'success' : 'danger')
                    ->url(fn($record) => $record->document_path ? $record->document_url : null, shouldOpenInNewTab: true)
                    ->tooltip(fn($record) => $record->document_path ? __('Click to view document') : __('No document attached')),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('employee_id')
                    ->label(__('Filter by Employee'))
                    ->searchable()
                    ->indicator(__('Employee'))
                    ->getSearchResultsUsing(function (string $search) {
                        return User::query()
                            ->where('manv', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(function ($user) {
                                return [$user->manv => "{$user->manv} - {$user->name}"];
                            });
                    })
                    ->getOptionLabelUsing(fn ($value) => User::where('manv', $value)->first()?->name)
                    ->query(function (Builder $query, $data) {
                        if (!empty($data['value'])) {
                            $query->whereHas('assignment', function (Builder $query) use ($data) {
                                $query->where('employee_id', $data['value']);
                            });
                        }
                    }),
                // Filter for documents
                Tables\Filters\Filter::make('has_document')
                    ->label(__('Has Document'))
                    ->query(fn(Builder $query): Builder => $query->whereNotNull('document_path'))
                    ->toggle(),
                // Filter for status
                SelectFilter::make('option_to_buy_status')
                    ->label(__('Status'))
                    ->options(AssignmentStatus::pluck('assignment_status', 'id'))
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\Action::make('download_document')
                    ->label(__('Download Document'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn(OptionToBuy $record): ?string => $record->document_path ? $record->document_url : null)
                    ->openUrlInNewTab()
                    ->visible(fn(OptionToBuy $record): bool => $record->document_path !== null),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['assignment.user', 'assignment.asset.model.brand', 'status.color']))
            ->defaultSort('id', 'desc')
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
            'index' => Pages\ListOptionToBuys::route('/'),
            'create' => Pages\CreateOptionToBuy::route('/create'),
            'view' => Pages\ViewOptionToBuy::route('/{record}'),
            'edit' => Pages\EditOptionToBuy::route('/{record}/edit'),
        ];
    }
}
