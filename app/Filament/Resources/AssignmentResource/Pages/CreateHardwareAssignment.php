<?php

namespace App\Filament\Resources\AssignmentResource\Pages;

use App\Filament\Resources\AssignmentResource;
use App\Filament\Resources\AssetResource\Forms\CommonFormComponents;
use App\Helpers\StatusSynchronizationHelper;
use App\Models\HardwareType;
use App\Models\Asset;
use App\Models\Hardware;
use App\Models\Purchase;
use App\Models\Lifecycle;
use App\Models\Assignment;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\CreateRecord;
use Filament\Forms\Form;
use Filament\Forms\Components\Group;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class CreateHardwareAssignment extends CreateRecord
{
    protected static string $resource = AssignmentResource::class;
    
    public ?string $assetType = 'hardware';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                // Main content column (left side)
                Group::make()
                    ->schema([
                        Section::make(__('User Assignment'))
                            ->icon('heroicon-o-user')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Select::make('manv')
                                            ->label(__('User'))
                                            ->placeholder(__('Search by Mã NV, name or department'))
                                            ->searchable()
                                            ->getSearchResultsUsing(function (string $search) {
                                                return \App\Models\User::query()
                                                    ->where(function ($query) use ($search) {
                                                        $searchTerms = explode(' ', trim($search));
                                                        foreach ($searchTerms as $term) {
                                                            $term = trim($term);
                                                            if (empty($term)) continue;
                                                            $query->where(function ($query) use ($term) {
                                                                $query->where('manv', 'like', "%{$term}%")
                                                                    ->orWhere('name', 'like', "%{$term}%")
                                                                    ->orWhere('department', 'like', "%{$term}%");
                                                            });
                                                        }
                                                    })
                                                    ->limit(50)
                                                    ->get()
                                                    ->mapWithKeys(function ($user) {
                                                        $label = "{$user->manv} - {$user->name}";
                                                        if ($user->department) {
                                                            $label .= " ({$user->department})";
                                                        }
                                                        return [$user->manv => $label];
                                                    })
                                                    ->toArray();
                                            })
                                            ->getOptionLabelUsing(function ($value) {
                                                $user = \App\Models\User::where('manv', $value)->first();
                                                return $user ? "{$user->manv} - {$user->name} " . ($user->department ? "({$user->department})" : "") : null;
                                            })
                                            ->inlineLabel(),
                                        \Filament\Forms\Components\DatePicker::make('assignment_date')
                                            ->label(__('Assignment Date'))
                                            ->native(false)
                                            ->displayFormat(__('date_format'))
                                            ->default(now())
                                            ->required()
                                            ->inlineLabel(),
                                    ]),
                            ]),

                        CommonFormComponents::getBasicDetailsSection($this->assetType, 'Dell, HP, Lenovo', 'Optiplex 7010, EliteBook 840 G7'),

                        Section::make(__('Hardware Details'))
                            ->icon('heroicon-o-computer-desktop')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Select::make('hardware_type')
                                            ->label(__('Hardware Type'))
                                            ->options(fn() => HardwareType::pluck('hardware_type', 'id'))
                                            ->required()
                                            ->createOptionForm([
                                                TextInput::make('hardware_type')
                                                    ->required()
                                                    ->placeholder('Desktop, Laptop, Server'),
                                            ])
                                            ->createOptionUsing(function ($data) {
                                                $hardwareType = HardwareType::create(['hardware_type' => $data['hardware_type']]);
                                                return $hardwareType->id;
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->inlineLabel(),
                                        TextInput::make('IS_Code')
                                            ->label('IS Code')
                                            ->required()
                                            ->placeholder('SN123456789')
                                            ->inlineLabel(),
                                    ]),
                                Grid::make(2)
                                    ->schema([
                                        Textarea::make('specifications')
                                            ->label(__('Specifications'))
                                            ->required()
                                            ->rows(3)
                                            ->placeholder('Intel Core i7, 16GB RAM, 512GB SSD...')
                                            ->columnSpan(1),
                                        Textarea::make('remarks')
                                            ->label(__('Remarks'))
                                            ->rows(3)
                                            ->placeholder(__('Additional information...'))
                                            ->columnSpan(1),
                                    ]),
                                ]),
                        ])
                        ->columnSpan(['lg' => 2]),

                // Sidebar column (right side)
                Group::make()
                    ->schema([
                        CommonFormComponents::getVendorSection(),
                        // CommonFormComponents::getPurchaseSection(),
                        CommonFormComponents::getLifecycleSection(),
                    ])
                    ->columnSpan(['lg' => 1])
            ])
            ->columns([
                'lg' => 3
            ]);
    }

    protected function handleRecordCreation(array $data): Assignment
    {
        return DB::transaction(function () use ($data) {
            // 1. Create Asset
            $asset = Asset::create([
                'asset_type' => 'hardware',
                'asset_status' => $data['asset_status'] ?? 1,
                'model_id' => $data['model_id'] ?? null,
                'cost_code' => $data['cost_code'] ?? null,
                'Asset_Code' => $data['Asset_Code'] ?? null,
                'remarks' => $data['remarks'] ?? null,
            ]);

            // 2. Create Hardware details
            Hardware::create([
                'asset_id' => $asset->id,
                'hardware_type' => $data['hardware_type'],
                'IS_Code' => $data['IS_Code'],
                'Asset_Code' => $data['Asset_Code'] ?? null,
                'specifications' => $data['specifications'],
                'warranty_expiration' => $data['retirement_date'] ?? null,
                'remarks' => $data['remarks'] ?? null,
            ]);

            // 3. Create Lifecycle & Purchase
            if (!empty($data['acquisition_date'])) {
                Lifecycle::create([
                    'asset_id' => $asset->id,
                    'acquisition_date' => $data['acquisition_date'],
                    'retirement_date' => $data['retirement_date'] ?? null,
                ]);
            }

            if (!empty($data['vendor_id'])) {
                Purchase::create([
                    'asset_id' => $asset->id,
                    'purchase_order_date' => $data['acquisition_date'] ?? now(),
                    'purchase_order_amount' => $data['purchase_order_amount'] ?? 0,
                    'vendor_id' => $data['vendor_id'],
                    'requestor' => $data['requestor'] ?? null,
                ]);
            }

            // 4. Create Assignment
            $assignment = Assignment::create([
                'asset_id' => $asset->id,
                'employee_id' => $data['manv'],
                'assignment_status' => 1, // Active
                'start_date' => $data['assignment_date'] ?? now(),
                'end_date' => null,
            ]);

            return $assignment;
        });
    }

    protected function getRedirectUrl(): string
    {
        return AssignmentResource::getUrl('index');
    }
}
