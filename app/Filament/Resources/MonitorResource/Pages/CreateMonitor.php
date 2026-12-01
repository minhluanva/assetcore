<?php

namespace App\Filament\Resources\MonitorResource\Pages;

use App\Filament\Resources\AssignmentResource\Pages\CreateHardwareAssignment;
use App\Filament\Resources\MonitorResource;
use App\Models\HardwareType;

class CreateMonitor extends CreateHardwareAssignment
{
    protected static string $resource = MonitorResource::class;

    public ?string $hardwareCategory = HardwareType::CATEGORY_MONITOR;
}
