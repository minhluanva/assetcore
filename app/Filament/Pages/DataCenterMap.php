<?php

namespace App\Filament\Pages;

use App\Models\Device;
use App\Models\DeviceLocation;
use App\Models\DeviceType;
use App\Models\Rack;
use App\Filament\Resources\DeviceResource;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;

class DataCenterMap extends Page implements HasForms, HasActions
{
    use InteractsWithForms, InteractsWithActions;
    use HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-map';

    protected static string $view = 'filament.pages.data-center-map';

    public static function getNavigationGroup(): ?string
    {
        return __('Infrastructure');
    }

    public static function getNavigationLabel(): string
    {
        return __('Data Center Map');
    }

    public function getTitle(): string
    {
        return __('Data Center Map');
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('createDeviceBtn')
                ->label(__('Add Device'))
                ->action(fn () => $this->mountAction('createDeviceInMap'))
                ->color('primary')
                ->icon('heroicon-o-plus'),
        ];
    }

    public ?int $activeLocationId = null;
    
    // New variables added by user in blade
    public bool $addingLocation = false;
    public string $newLocationName = '';

    public function mount()
    {
        $firstLocation = DeviceLocation::active()->first();
        if ($firstLocation) {
            $this->activeLocationId = $firstLocation->id;
        }
    }

    public function setActiveLocation($locationId)
    {
        $this->activeLocationId = $locationId;
        $this->addingLocation = false;
    }

    public function saveLocation()
    {
        if (!empty($this->newLocationName)) {
            $loc = DeviceLocation::create([
                'name' => $this->newLocationName,
                'status' => 'active'
            ]);
            $this->activeLocationId = $loc->id;
            $this->newLocationName = '';
            $this->addingLocation = false;
            
            Notification::make()->title(__('Location created'))->success()->send();
        }
    }

    public function createRackAction(): Action
    {
        return Action::make('createRack')
            ->label(__('Create Rack'))
            ->modalHeading(__('Create New Rack'))
            ->modalWidth('md')
            ->form([
                TextInput::make('name')->label(__('Rack Name'))->required(),
                TextInput::make('total_u_slots')->label(__('Total U Slots'))->numeric()->default(42)->required(),
            ])
            ->action(function (array $data) {
                Rack::create([
                    'name' => $data['name'],
                    'total_u_slots' => $data['total_u_slots'],
                    'location_id' => $this->activeLocationId,
                    'status' => 'active',
                ]);
                Notification::make()->title(__('Rack created'))->success()->send();
            });
    }

    public function createDeviceInMapAction(): Action
    {
        return Action::make('createDeviceInMap')
            ->model(Device::class)
            ->label(__('Create Device'))
            ->modalHeading(__('Create Device'))
            ->slideOver()
            ->form(function (array $arguments) {
                $hasRack = isset($arguments['rack']);
                
                return [
                    TextInput::make('device_name')
                        ->label(__('Device Name'))
                        ->required(),
                    Select::make('device_type_id')
                        ->label(__('Device Type'))
                        ->relationship('deviceType', 'name')
                        ->createOptionForm([
                            TextInput::make('name')->required()->label(__('Name')),
                        ])
                        ->required(),
                    Select::make('status')
                        ->label(__('Status'))
                        ->options([
                            'active' => __('Active'),
                            'inactive' => __('Inactive'),
                            'maintenance' => __('Maintenance'),
                            'decommissioned' => __('Decommissioned'),
                        ])
                        ->default('active')
                        ->required(),
                    Select::make('rack_id')
                        ->label(__('Rack'))
                        ->relationship('rack', 'name', function ($query) {
                            if ($this->activeLocationId) {
                                return $query->where('location_id', $this->activeLocationId);
                            }
                            return $query;
                        })
                        ->createOptionForm([
                            TextInput::make('name')->required()->label(__('Name')),
                            TextInput::make('total_u_slots')->numeric()->default(42)->required()->label(__('Total U Slots')),
                            \Filament\Forms\Components\Hidden::make('location_id')->default($this->activeLocationId),
                            \Filament\Forms\Components\Hidden::make('status')->default('active'),
                        ])
                        ->default($arguments['rack'] ?? null)
                        ->disabled($hasRack)
                        ->dehydrated(),
                    TextInput::make('u_position')
                        ->label(__('U Position'))
                        ->helperText(__('Rack slot number (e.g., 10 or 10-11)')),
                    TextInput::make('u_size')
                        ->label(__('U Size'))
                        ->numeric()
                        ->default(1),
                    TextInput::make('management_ip')
                        ->label(__('Management IP'))
                        ->ipv4(),
                    TextInput::make('service_ip')
                        ->label(__('Service IP'))
                        ->ipv4(),
                    DatePicker::make('warranty_expiration')
                        ->label(__('Warranty Expiration')),
                    Textarea::make('notes')
                        ->label(__('Notes'))
                        ->columnSpanFull(),
                ];
            })
            ->action(function (array $data) {
                Device::create([
                    'device_name' => $data['device_name'],
                    'device_type_id' => $data['device_type_id'],
                    'status' => $data['status'],
                    'rack_id' => $data['rack_id'] ?? null,
                    'u_position' => $data['u_position'] ?? null,
                    'u_size' => $data['u_size'] ?? 1,
                    'management_ip' => $data['management_ip'] ?? null,
                    'service_ip' => $data['service_ip'] ?? null,
                    'warranty_expiration' => $data['warranty_expiration'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);
                Notification::make()->title(__('Device created'))->success()->send();
            });
    }

    public function editDeviceAction(): Action
    {
        return Action::make('editDevice')
            ->label(__('Edit Device'))
            ->slideOver()
            ->modalHeading(fn (array $arguments) => Device::find($arguments['device'])?->device_name ?? __('Edit Device'))
            ->form([
                Select::make('status')
                    ->label(__('Status'))
                    ->options([
                        'active' => __('Active'),
                        'inactive' => __('Inactive'),
                        'maintenance' => __('Maintenance'),
                        'decommissioned' => __('Decommissioned'),
                    ])
                    ->required(),
                TextInput::make('u_position')
                    ->label(__('U Position'))
                    ->helperText(__('Rack slot number (e.g., 10 or 10-11)')),
                TextInput::make('management_ip')
                    ->label(__('Management IP'))
                    ->ipv4(),
                TextInput::make('service_ip')
                    ->label(__('Service IP'))
                    ->ipv4(),
                DatePicker::make('warranty_expiration')
                    ->label(__('Warranty Expiration')),
                Textarea::make('notes')
                    ->label(__('Notes'))
                    ->columnSpanFull(),
            ])
            ->fillForm(function (array $arguments) {
                return Device::find($arguments['device'])?->only(['status', 'management_ip', 'service_ip', 'warranty_expiration', 'notes', 'u_position']) ?? [];
            })
            ->action(function (array $data, array $arguments) {
                $device = Device::find($arguments['device']);
                if ($device) {
                    $device->update($data);
                    Notification::make()->title(__('Saved successfully'))->success()->send();
                }
            });
    }

    protected function getViewData(): array
    {
        $locations = DeviceLocation::active()->get();
        $racks = collect();
        $deviceTypes = DeviceType::all();
        
        if ($this->activeLocationId) {
            $racks = Rack::with(['devices.deviceType'])
                ->where('location_id', $this->activeLocationId)
                ->get();
        }

        $unrackedDevices = Device::unracked()
            ->with('deviceType')
            ->whereHas('rack', function($q) {
                if ($this->activeLocationId) {
                    $q->where('location_id', $this->activeLocationId);
                }
            })
            ->orWhereNull('rack_id')
            ->get();

        return [
            'locations' => $locations,
            'racks' => $racks,
            'unrackedDevices' => $unrackedDevices,
            'deviceTypes' => $deviceTypes,
        ];
    }
}
