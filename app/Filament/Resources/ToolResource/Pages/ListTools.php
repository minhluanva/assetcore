<?php

namespace App\Filament\Resources\ToolResource\Pages;

use App\Filament\Resources\AssignmentResource\Pages\ListAssignments;
use App\Filament\Resources\ToolResource;
use App\Models\HardwareType;

class ListTools extends ListAssignments
{
    protected static string $resource = ToolResource::class;

    public static function getCategory(): string
    {
        return HardwareType::CATEGORY_TOOL;
    }
}
