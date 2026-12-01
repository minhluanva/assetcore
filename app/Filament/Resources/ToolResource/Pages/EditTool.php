<?php

namespace App\Filament\Resources\ToolResource\Pages;

use App\Filament\Resources\AssignmentResource\Pages\EditAssignment;
use App\Filament\Resources\ToolResource;
use App\Models\HardwareType;

class EditTool extends EditAssignment
{
    protected static string $resource = ToolResource::class;

    public ?string $hardwareCategory = HardwareType::CATEGORY_TOOL;
}
