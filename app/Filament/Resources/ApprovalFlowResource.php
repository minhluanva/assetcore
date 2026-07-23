<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ApprovalFlowResource\Pages;
use App\Filament\Resources\ApprovalFlowResource\RelationManagers;
use App\Models\ApprovalFlow;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ApprovalFlowResource extends Resource
{
    protected static ?string $model = ApprovalFlow::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function getNavigationLabel(): string
    {
        return __('Approval Flow');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Security');
    }

    public static function getPluralLabel(): string
    {
        return __('Approval Flow');
    }

    public static function getModelLabel(): string
    {
        return __('Approval Flow');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Process Configuration'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('Workflow Name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('model_type')
                            ->label(__('Target Model'))
                            ->options([
                                \App\Models\Handover::class => __('Handover Protocol'),
                                \App\Models\AssetRequest::class => __('Asset Request'),
                            ])
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label(__('Is Active'))
                            ->default(true)
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make(__('Approval Steps'))
                    ->schema([
                        Forms\Components\Repeater::make('steps')
                            ->relationship('steps')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label(__('Step Name'))
                                    ->placeholder(__('e.g. Manager Approval'))
                                    ->required()
                                    ->columnSpan(2),
                                Forms\Components\TextInput::make('key')
                                    ->label(__('Action Key'))
                                    ->placeholder(__('e.g. sign_manager'))
                                    ->required(),
                                Forms\Components\Select::make('dynamic_role')
                                    ->label(__('Dynamic Role'))
                                    ->options([
                                        'recipient' => __('Recipient (Employee)'),
                                        'transferor' => __('Transferor (Previous Holder)'),
                                    ])
                                    ->nullable()
                                    ->reactive(),
                                Forms\Components\Select::make('role')
                                    ->label(__('System Role'))
                                    ->options(\Spatie\Permission\Models\Role::pluck('name', 'name'))
                                    ->nullable()
                                    ->hidden(fn ($get) => $get('dynamic_role') !== null),
                                Forms\Components\Select::make('user_id')
                                    ->label(__('Specific User'))
                                    ->relationship('user', 'name')
                                    ->nullable()
                                    ->searchable()
                                    ->hidden(fn ($get) => $get('dynamic_role') !== null || $get('role') !== null),
                                Forms\Components\Toggle::make('require_signature')
                                    ->label(__('Require SignaturePad'))
                                    ->default(true),
                                Forms\Components\Hidden::make('sort_order'),
                            ])
                            ->orderColumn('sort_order')
                            ->defaultItems(1)
                            ->columns(2)
                            ->addActionLabel(__('Add Step'))
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Workflow Name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('model_type')
                    ->label(__('Target Model'))
                    ->formatStateUsing(fn ($state) => match ($state) {
                        \App\Models\Handover::class => __('Handover Protocol'),
                        \App\Models\AssetRequest::class => __('Asset Request'),
                        default => $state,
                    })
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('Is Active'))
                    ->boolean(),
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
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
            'index' => Pages\ListApprovalFlows::route('/'),
            'create' => Pages\CreateApprovalFlow::route('/create'),
            'edit' => Pages\EditApprovalFlow::route('/{record}/edit'),
        ];
    }
}
