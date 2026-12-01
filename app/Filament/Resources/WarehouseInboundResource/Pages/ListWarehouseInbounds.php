<?php

namespace App\Filament\Resources\WarehouseInboundResource\Pages;

use App\Filament\Concerns\InteractsWithStockModuleTabs;
use App\Filament\Resources\WarehouseInboundResource;
use App\Filament\Support\InventoryPeriodNavigation;
use App\Filament\Support\StockNavigation;
use App\Filament\Resources\WarehouseOutboundResource;
use App\Models\Material;
use App\Models\PeripheralType;
use App\Models\WarehouseInbound;
use App\Services\WarehouseService;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Forms;
use Filament\Notifications\Notification;
use Livewire\Attributes\Url;

class ListWarehouseInbounds extends ListRecords
{
    use InteractsWithStockModuleTabs;

    protected static string $resource = WarehouseInboundResource::class;

    protected static string $view = 'filament.resources.warehouse-inbound-resource.pages.list-records';

    #[Url(as: 'period', except: '')]
    public ?string $period = 'years';

    public function getTitle(): string
    {
        return '';
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getSubheading(): ?string
    {
        return null;
    }

    public function getStockModuleActiveTab(): string
    {
        return StockNavigation::TAB_INVENTORY;
    }

    public function mount(): void
    {
        parent::mount();

        $this->activeTab = null;

        if (request()->has('activeTab') && ! request()->has('period')) {
            $legacy = request()->query('activeTab');

            $this->redirect(
                InventoryPeriodNavigation::url(
                    filled($legacy) && $legacy !== 'years' ? (string) $legacy : 'years'
                ),
                navigate: false,
            );

            return;
        }

        if (blank($this->period)) {
            $this->period = 'years';
        }
    }

    public function getStockPeriodTabs(): array
    {
        return InventoryPeriodNavigation::tabs($this->period);
    }

    public function getStockPeriodSubtitle(): ?string
    {
        return InventoryPeriodNavigation::subtitle($this->period);
    }

    public function table(\Filament\Tables\Table $table): \Filament\Tables\Table
    {
        return WarehouseInboundResource::inventoryTable($table, $this->period);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('Add New Stock')),
            Actions\Action::make('assign_to_user')
                ->label(__('Assign to user'))
                ->icon('heroicon-o-user-plus')
                ->color('success')
                ->modalWidth('3xl')
                ->form([
                    Forms\Components\Select::make('peripheral_type_id')
                        ->label(__('Peripheral Type'))
                        ->options(PeripheralType::pluck('peripherals_type', 'id'))
                        ->required()
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                            $set('material_id', null);
                            $set('available_stock', 0);
                            \App\Filament\Support\StockAssetFormHelper::prefillFromSelection(
                                $state,
                                null,
                                $get('user_id'),
                                $get('quantity'),
                                $get,
                                $set
                            );
                        }),

                    Forms\Components\Select::make('material_id')
                        ->label(__('Material'))
                        ->options(function (Forms\Get $get) {
                            $peripheralTypeId = $get('peripheral_type_id');
                            if (!$peripheralTypeId) return [];

                            $materialIds = WarehouseInbound::query()
                                ->where('peripheral_type_id', $peripheralTypeId)
                                ->whereNotNull('material_id')
                                ->distinct()
                                ->pluck('material_id');

                            return Material::query()
                                ->whereIn('id', $materialIds)
                                ->get()
                                ->mapWithKeys(fn ($m) => [$m->id => $m->material_code . ' - ' . $m->material_name]);
                        })
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                            $peripheralTypeId = $get('peripheral_type_id');
                            if ($peripheralTypeId && $state) {
                                $stock = WarehouseInbound::getAvailableStockByMaterial($peripheralTypeId, $state);
                                $set('available_stock', $stock);
                            } else {
                                $set('available_stock', 0);
                            }
                            \App\Filament\Support\StockAssetFormHelper::prefillFromSelection(
                                $peripheralTypeId,
                                $state,
                                $get('user_id'),
                                $get('quantity'),
                                $get,
                                $set,
                                autoToggle: false
                            );
                        }),

                    Forms\Components\TextInput::make('available_stock')
                        ->label(__('Current Stock'))
                        ->disabled()
                        ->dehydrated(false)
                        ->default(0),

                    Forms\Components\Select::make('user_id')
                        ->label(__('Select User'))
                        ->placeholder(__('Search by ID, name, or department'))
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                            if ($state) {
                                $user = \App\Models\User::find($state);
                                if ($user) {
                                    $set('assigned_department', $user->department);
                                    if ($user->factory_id) {
                                        $set('asset_factory_id', $user->factory_id);
                                    }
                                }
                            }
                        })
                        ->getSearchResultsUsing(function (string $search) {
                            return \App\Models\User::searchByTerm($search)
                                ->get()
                                ->mapWithKeys(function ($user) {
                                    return [$user->id => \App\Models\User::toSelectOption($user)];
                                })
                                ->toArray();
                        })
                        ->getOptionLabelUsing(function ($value) {
                            $user = \App\Models\User::find($value);
                            if ($user) {
                                $label = "{$user->manv} - {$user->name}";
                                if ($user->department) {
                                    $label .= " ({$user->department})";
                                }
                                return $label;
                            }
                            return null;
                        })
                        ->required(),

                    Forms\Components\TextInput::make('quantity')
                        ->label(__('Quantity to Assign'))
                        ->numeric()
                        ->required()
                        ->minValue(1)
                        ->live(debounce: 350)
                        ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                            if ($get('register_as_asset')) {
                                \App\Filament\Support\StockAssetFormHelper::syncUnitsState(max(1, (int) $state), $get, $set);
                            }
                        })
                        ->maxValue(function (Forms\Get $get) {
                            $peripheralTypeId = $get('peripheral_type_id');
                            $materialId = $get('material_id');
                            if ($peripheralTypeId && $materialId) {
                                return WarehouseInbound::getAvailableStockByMaterial($peripheralTypeId, $materialId);
                            }
                            return 0;
                        })
                        ->helperText(function (Forms\Get $get) {
                            $peripheralTypeId = $get('peripheral_type_id');
                            $materialId = $get('material_id');
                            if ($peripheralTypeId && $materialId) {
                                $stock = WarehouseInbound::getAvailableStockByMaterial($peripheralTypeId, $materialId);
                                return __("Current stock: :stock units (priced using the weighted average method)", ['stock' => $stock]);
                            }
                            return __("Please select peripheral type and material first");
                        }),

                    Forms\Components\DatePicker::make('outbound_date')
                        ->label(__('Outbound Date'))
                        ->required()
                        ->default(now()->toDateString()),

                    Forms\Components\Textarea::make('notes')
                        ->label(__('Notes'))
                        ->rows(2)
                        ->nullable(),

                    ...\App\Filament\Support\StockAssetFormHelper::buildRegistrationSchema(isModalContext: false),
                ])
                ->action(function (array $data) {
                    $warehouseService = new WarehouseService();
                    
                    try {
                        $createdAssets = \Illuminate\Support\Facades\DB::transaction(function () use ($warehouseService, $data) {
                            $outboundDate = $data['outbound_date'] ?? now()->toDateString();
                            $outboundCode = WarehouseOutboundResource::generateOutboundCode($outboundDate);
                            $outboundMonth = \Carbon\Carbon::parse($outboundDate)->format('m/Y');

                            $distributedRecords = $warehouseService->assignToUserWithAverage(
                                peripheral_type_id: $data['peripheral_type_id'],
                                material_id: $data['material_id'],
                                warehouse_outbound: $outboundCode,
                                quantity: $data['quantity'],
                                user_id: $data['user_id'],
                                outbound_month: $outboundMonth,
                                notes: $data['notes'] ?? null,
                                outbound_date: $outboundDate,
                            );

                            if (!empty($data['register_as_asset']) && !empty($data['asset_units'])) {
                                return app(\App\Services\StockAssetSyncService::class)
                                    ->createAssetsFromOutbounds($distributedRecords, $data);
                            }

                            return collect();
                        });

                        $body = __("Successfully assigned :quantity items to the user (weighted average pricing)", ['quantity' => $data['quantity']]);
                        if ($createdAssets->isNotEmpty()) {
                            $body .= ' • ' . __('Also registered :count tracked asset(s).', ['count' => $createdAssets->count()]);
                        }

                        $notif = Notification::make()
                            ->success()
                            ->title(__('Assignment Successful'))
                            ->body($body);

                        if ($createdAssets->isNotEmpty()) {
                            $targetUrl = \App\Filament\Support\StockAssetFormHelper::targetResourceUrl($data['asset_category'] ?? null);
                            if ($targetUrl) {
                                $notif->actions([
                                    \Filament\Notifications\Actions\Action::make('view_assets')
                                        ->label(__('View Assets'))
                                        ->url($targetUrl),
                                ]);
                            }
                        }

                        $notif->send();

                        $this->resetTable();
                    } catch (\Illuminate\Validation\ValidationException $e) {
                        throw $e;
                    } catch (\Exception $e) {
                        Notification::make()
                            ->danger()
                            ->title(__('Error'))
                            ->body($e->getMessage())
                            ->send();
                        
                        throw $e;
                    }
                })
                ->modalHeading(__('Assign Equipment'))
                ->modalDescription(__('Items are issued using the weighted average unit price (stock + receipts to date).'))
        ];
    }
}

