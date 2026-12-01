<?php

namespace App\Filament\Resources\MonitorResource\Pages;

use App\Filament\Resources\AssignmentResource\Pages\EditAssignment;
use App\Filament\Resources\MonitorResource;
use App\Models\HardwareType;

class EditMonitor extends EditAssignment
{
    protected static string $resource = MonitorResource::class;

    public ?string $hardwareCategory = HardwareType::CATEGORY_MONITOR;
}
