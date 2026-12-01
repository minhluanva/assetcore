<?php

namespace App\Filament\Resources\MonitorResource\Pages;

use App\Filament\Resources\AssignmentResource\Pages\ListAssignments;
use App\Filament\Resources\MonitorResource;
use App\Models\HardwareType;

class ListMonitors extends ListAssignments
{
    protected static string $resource = MonitorResource::class;

    public static function getCategory(): string
    {
        return HardwareType::CATEGORY_MONITOR;
    }
}
