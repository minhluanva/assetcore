<?php

namespace App\Filament\Resources\ToolResource\Pages;

use App\Filament\Resources\AssignmentResource\Pages\CreateHardwareAssignment;
use App\Filament\Resources\ToolResource;
use App\Models\HardwareType;

class CreateTool extends CreateHardwareAssignment
{
    protected static string $resource = ToolResource::class;

    public ?string $hardwareCategory = HardwareType::CATEGORY_TOOL;
}
