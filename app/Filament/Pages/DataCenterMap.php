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
use App\Filament\Actions\ImportRacksAction;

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
            ImportRacksAction::make('importRacks')
                ->label(__('Import Excel/CSV')),
            $this->createBatchRacksAction()
                ->color('success')
                ->icon('heroicon-o-rectangle-stack'),
            $this->createDeviceInMapAction()
                ->label(__('Add Device'))
                ->color('primary')
                ->icon('heroicon-o-plus'),
        ];
    }

    public ?int $activeLocationId = null;
    public ?int $openRackId = null;
    public bool $showAddLocation = false;
    public bool $addingLocation = false;
    public string $newLocationName = '';

    public function mount()
    {
        $firstLocation = DeviceLocation::active()->orderBy('name', 'asc')->first();
        if ($firstLocation) {
            $this->activeLocationId = $firstLocation->id;
        }
    }

    public function selectLocation($locationId)
    {
        $this->activeLocationId = $locationId;
        $this->showAddLocation = false;
        $this->addingLocation = false;
    }

    public function setActiveLocation($locationId)
    {
        $this->selectLocation($locationId);
    }

    public function toggleAddPanel($rackId)
    {
        if ($this->openRackId === $rackId) {
            $this->openRackId = null;
        } else {
            $this->openRackId = $rackId;
        }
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
            $this->showAddLocation = false;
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
                TextInput::make('position_detail')
                    ->label(__('Detailed Position / Room'))
                    ->placeholder(__('e.g. Server Room 2nd Floor, Row B')),
                TextInput::make('total_u_slots')->label(__('Total U Slots'))->numeric()->default(42)->required(),
            ])
            ->action(function (array $data) {
                Rack::create([
                    'name' => $data['name'],
                    'position_detail' => $data['position_detail'] ?? null,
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
                    TextInput::make('brand')
                        ->label(__('Brand')),
                    TextInput::make('model')
                        ->label(__('Model')),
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
                        ->default($arguments['u_position'] ?? null)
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
                    DatePicker::make('purchase_date')
                        ->label(__('Purchase Date')),
                    Select::make('warranty_months')
                        ->label(__('Warranty Period'))
                        ->options([
                            6 => __('6 months'),
                            12 => __('12 months (1 year)'),
                            18 => __('18 months'),
                            24 => __('24 months (2 years)'),
                            36 => __('36 months (3 years)'),
                            48 => __('48 months (4 years)'),
                            60 => __('60 months (5 years)'),
                        ]),
                    DatePicker::make('warranty_expiration')
                        ->label(__('Warranty Expiration')),
                    TextInput::make('vendor')
                        ->label(__('Vendor / Supplier')),
                    Textarea::make('notes')
                        ->label(__('Notes'))
                        ->columnSpanFull(),
                ];
            })
            ->action(function (array $data) {
                $rack = !empty($data['rack_id']) ? Rack::find($data['rack_id']) : null;
                $locationId = $rack?->location_id ?: $this->activeLocationId;

                Device::create([
                    'device_name' => $data['device_name'],
                    'brand' => $data['brand'] ?? null,
                    'model' => $data['model'] ?? null,
                    'device_type_id' => $data['device_type_id'],
                    'status' => $data['status'],
                    'location_id' => $locationId,
                    'rack_id' => $rack?->id,
                    'u_position' => $data['u_position'] ?? null,
                    'u_size' => $data['u_size'] ?? 1,
                    'management_ip' => $data['management_ip'] ?? null,
                    'service_ip' => $data['service_ip'] ?? null,
                    'purchase_date' => $data['purchase_date'] ?? null,
                    'warranty_months' => $data['warranty_months'] ?? null,
                    'warranty_expiration' => $data['warranty_expiration'] ?? null,
                    'vendor' => $data['vendor'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);
                Notification::make()->title(__('Device created'))->success()->send();
            });
    }

    public function editDeviceAction(): Action
    {
        return Action::make('editDevice')
            ->model(Device::class)
            ->label(__('Edit Device'))
            ->slideOver()
            ->modalHeading(fn (array $arguments) => Device::find($arguments['device'] ?? null)?->device_name ?? __('Edit Device'))
            ->form([
                TextInput::make('device_name')
                    ->label(__('Device Name'))
                    ->required(),
                TextInput::make('brand')
                    ->label(__('Brand')),
                TextInput::make('model')
                    ->label(__('Model')),
                Select::make('device_type_id')
                    ->label(__('Device Type'))
                    ->options(fn () => DeviceType::pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                Select::make('status')
                    ->label(__('Status'))
                    ->options([
                        'active' => __('Active'),
                        'inactive' => __('Inactive'),
                        'maintenance' => __('Maintenance'),
                        'decommissioned' => __('Decommissioned'),
                    ])
                    ->required(),
                Select::make('rack_id')
                    ->label(__('Rack'))
                    ->options(fn () => Rack::when($this->activeLocationId, fn ($q) => $q->where('location_id', $this->activeLocationId))->pluck('name', 'id'))
                    ->searchable(),
                TextInput::make('u_position')
                    ->label(__('U Position'))
                    ->helperText(__('Rack slot number (e.g., 10 or 10-11)')),
                TextInput::make('u_size')
                    ->label(__('U Size'))
                    ->numeric()
                    ->default(1)
                    ->required(),
                TextInput::make('management_ip')
                    ->label(__('Management IP'))
                    ->ipv4(),
                TextInput::make('service_ip')
                    ->label(__('Service IP'))
                    ->ipv4(),
                DatePicker::make('purchase_date')
                    ->label(__('Purchase Date')),
                Select::make('warranty_months')
                    ->label(__('Warranty Period'))
                    ->options([
                        6 => __('6 months'),
                        12 => __('12 months (1 year)'),
                        18 => __('18 months'),
                        24 => __('24 months (2 years)'),
                        36 => __('36 months (3 years)'),
                        48 => __('48 months (4 years)'),
                        60 => __('60 months (5 years)'),
                    ]),
                DatePicker::make('warranty_expiration')
                    ->label(__('Warranty Expiration')),
                TextInput::make('vendor')
                    ->label(__('Vendor / Supplier')),
                Textarea::make('notes')
                    ->label(__('Notes'))
                    ->columnSpanFull(),
            ])
            ->fillForm(function (array $arguments) {
                $deviceId = $arguments['device'] ?? null;
                $device = $deviceId ? Device::find($deviceId) : null;
                return $device ? $device->only([
                    'device_name',
                    'brand',
                    'model',
                    'device_type_id',
                    'status',
                    'rack_id',
                    'u_position',
                    'u_size',
                    'management_ip',
                    'service_ip',
                    'purchase_date',
                    'warranty_months',
                    'warranty_expiration',
                    'vendor',
                    'notes',
                ]) : [];
            })
            ->action(function (array $data, array $arguments) {
                $deviceId = $arguments['device'] ?? null;
                $device = $deviceId ? Device::find($deviceId) : null;
                if ($device) {
                    try {
                        $device->update($data);
                        Notification::make()->title(__('Saved successfully'))->success()->send();
                    } catch (\Exception $e) {
                        Notification::make()
                            ->title(__('Lỗi vị trí U!'))
                            ->body(__('Vị trí U này đã có thiết bị khác chiếm giữ trong cùng tủ Rack.'))
                            ->warning()
                            ->send();
                    }
                }
            });
    }

    public function importRacksAction(): Action
    {
        return ImportRacksAction::make('importRacks');
    }

    public function createBatchRacksAction(): Action
    {
        return Action::make('createBatchRacks')
            ->label(__('Tạo hàng loạt tủ Rack'))
            ->modalHeading(__('Tạo hàng loạt tủ Rack (Batch Create)'))
            ->modalWidth('md')
            ->form([
                TextInput::make('prefix')
                    ->label(__('Tiền tố tên tủ Rack (Prefix)'))
                    ->default('Rack-A-')
                    ->required(),
                TextInput::make('start_num')
                    ->label(__('Từ số'))
                    ->numeric()
                    ->default(1)
                    ->required(),
                TextInput::make('end_num')
                    ->label(__('Đến số'))
                    ->numeric()
                    ->default(10)
                    ->required(),
                Select::make('location_id')
                    ->label(__('Phòng máy (Location)'))
                    ->options(DeviceLocation::active()->pluck('name', 'id'))
                    ->default(fn () => $this->activeLocationId)
                    ->required(),
                TextInput::make('position_detail')
                    ->label(__('Detailed Position / Room'))
                    ->placeholder(__('e.g. Server Room 2nd Floor, Row B')),
                TextInput::make('total_u_slots')
                    ->label(__('Số U mỗi tủ'))
                    ->numeric()
                    ->default(42)
                    ->required(),
            ])
            ->action(function (array $data) {
                $start = (int) $data['start_num'];
                $end = (int) $data['end_num'];
                if ($end < $start) {
                    Notification::make()->title(__('Số kết thúc phải lớn hơn hoặc bằng số bắt đầu.'))->danger()->send();
                    return;
                }

                $count = 0;
                for ($i = $start; $i <= $end; $i++) {
                    $name = sprintf('%s%02d', $data['prefix'], $i);
                    Rack::create([
                        'name' => $name,
                        'position_detail' => $data['position_detail'] ?? null,
                        'total_u_slots' => $data['total_u_slots'],
                        'location_id' => $data['location_id'],
                        'status' => 'active',
                    ]);
                    $count++;
                }

                $this->activeLocationId = $data['location_id'];
                Notification::make()->title(__("Đã tạo thành công :count tủ Rack", ['count' => $count]))->success()->send();
            });
    }

    public function duplicateRackAction(): Action
    {
        return Action::make('duplicateRack')
            ->label(__('Nhân bản tủ Rack'))
            ->modalHeading(__('Nhân bản tủ Rack'))
            ->form(function (array $arguments) {
                $rack = isset($arguments['rack']) ? Rack::find($arguments['rack']) : null;
                return [
                    TextInput::make('name')
                        ->label(__('Tên tủ Rack mới'))
                        ->default($rack ? $rack->name . ' (Copy)' : '')
                        ->required(),
                    Select::make('location_id')
                        ->label(__('Phòng máy'))
                        ->options(DeviceLocation::active()->pluck('name', 'id'))
                        ->default($rack?->location_id ?? $this->activeLocationId)
                        ->required(),
                    TextInput::make('position_detail')
                        ->label(__('Detailed Position / Room'))
                        ->default($rack?->position_detail ?? ''),
                    TextInput::make('total_u_slots')
                        ->label(__('Tổng số U'))
                        ->numeric()
                        ->default($rack?->total_u_slots ?? 42)
                        ->required(),
                ];
            })
            ->action(function (array $data) {
                Rack::create([
                    'name' => $data['name'],
                    'position_detail' => $data['position_detail'] ?? null,
                    'location_id' => $data['location_id'],
                    'total_u_slots' => $data['total_u_slots'],
                    'status' => 'active',
                ]);
                Notification::make()->title(__('Đã nhân bản tủ Rack thành công'))->success()->send();
            });
    }

    public function deleteRackAction(): Action
    {
        return Action::make('deleteRack')
            ->label(__('Xóa tủ Rack'))
            ->modalHeading(__('Xóa tủ Rack'))
            ->requiresConfirmation()
            ->color('danger')
            ->action(function (array $arguments) {
                $rack = Rack::find($arguments['rack'] ?? null);
                if ($rack) {
                    $rack->delete();
                    Notification::make()->title(__('Đã xóa tủ Rack thành công'))->success()->send();
                }
            });
    }

    public function moveDeviceToSlot($deviceId, $targetRackId, $targetUPosition)
    {
        $device = Device::find($deviceId);
        if (!$device) {
            Notification::make()->title(__('Không tìm thấy thiết bị'))->danger()->send();
            return;
        }

        $rack = Rack::find($targetRackId);
        if (!$rack) {
            Notification::make()->title(__('Không tìm thấy tủ Rack'))->danger()->send();
            return;
        }

        // Check if slot is already taken by another device
        $existingDevice = Device::where('rack_id', $targetRackId)
            ->where('u_position', (string) $targetUPosition)
            ->where('id', '!=', $deviceId)
            ->first();

        if ($existingDevice) {
            Notification::make()
                ->title(__('Vị trí U đã bị chiếm!'))
                ->body(__("Vị trí U:u tại tủ :rack đã có thiết bị ':name' chiếm chỗ. Vui lòng chọn vị trí U khác.", [
                    'u' => $targetUPosition,
                    'rack' => $rack->name,
                    'name' => $existingDevice->device_name,
                ]))
                ->warning()
                ->send();
            return;
        }

        try {
            $device->update([
                'rack_id' => $targetRackId,
                'u_position' => (string) $targetUPosition,
            ]);

            Notification::make()
                ->title(__('Đã di chuyển thiết bị thành công'))
                ->body(__("Đã chuyển thiết bị :device vào tủ :rack tại vị trí U:u", [
                    'device' => $device->device_name,
                    'rack' => $rack->name,
                    'u' => $targetUPosition,
                ]))
                ->success()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title(__('Không thể di chuyển thiết bị'))
                ->body($e->getMessage())
                ->warning()
                ->send();
        }
    }

    public function moveDeviceToRackFirstAvailableSlot($deviceId, $targetRackId)
    {
        $device = Device::find($deviceId);
        if (!$device) return;

        $rack = Rack::with('devices')->find($targetRackId);
        if (!$rack) return;

        $uSize = max(1, $device->u_size);

        // Find occupied U slots in target rack
        $occupiedSlots = [];
        foreach ($rack->devices as $d) {
            if ($d->id == $deviceId) continue;
            $startU = intval($d->u_position);
            $size = max(1, $d->u_size);
            for ($i = $startU; $i < $startU + $size; $i++) {
                $occupiedSlots[$i] = true;
            }
        }

        // Find first U position that can fit $uSize
        $foundU = null;
        for ($u = 1; $u <= ($rack->total_u_slots - $uSize + 1); $u++) {
            $fits = true;
            for ($checkU = $u; $checkU < $u + $uSize; $checkU++) {
                if (isset($occupiedSlots[$checkU])) {
                    $fits = false;
                    break;
                }
            }
            if ($fits) {
                $foundU = $u;
                break;
            }
        }

        if (!$foundU) {
            Notification::make()
                ->title(__('Tủ Rack đã hết chỗ!'))
                ->body(__("Tủ :rack không còn đủ :size U trống liên tiếp.", ['rack' => $rack->name, 'size' => $uSize]))
                ->warning()
                ->send();
            return;
        }

        $this->moveDeviceToSlot($deviceId, $targetRackId, $foundU);
    }

    public function unrackDevice($deviceId)
    {
        $device = Device::find($deviceId);
        if ($device) {
            $device->update([
                'rack_id' => null,
                'u_position' => null,
                'location_id' => $this->activeLocationId ?: $device->location_id ?: $device->rack?->location_id,
            ]);

            Notification::make()
                ->title(__('Đã gỡ thiết bị khỏi tủ Rack'))
                ->body(__("Đã chuyển :device về danh sách thiết bị chưa lắp rack", ['device' => $device->device_name]))
                ->info()
                ->send();
        }
    }

    protected function getViewData(): array
    {
        $locations = DeviceLocation::active()->withCount('racks')->orderBy('name', 'asc')->get();
        $racks = collect();
        $deviceTypes = DeviceType::all();
        
        if ($this->activeLocationId) {
            $racks = Rack::with(['devices.deviceType'])
                ->where('location_id', $this->activeLocationId)
                ->get();
        }

        $unrackedDevices = Device::unracked()
            ->with(['deviceType', 'location'])
            ->where(function ($q) {
                if ($this->activeLocationId) {
                    $q->where('location_id', $this->activeLocationId)
                      ->orWhereHas('rack', fn ($rq) => $rq->where('location_id', $this->activeLocationId));
                }
            })
            ->get();

        return [
            'locations' => $locations,
            'racks' => $racks,
            'deviceTypes' => $deviceTypes,
            'unrackedDevices' => $unrackedDevices,
            'activeLocationId' => $this->activeLocationId,
            'showAddLocation' => $this->showAddLocation,
            'addingLocation' => $this->addingLocation,
            'openRackId' => $this->openRackId,
        ];
    }
}
