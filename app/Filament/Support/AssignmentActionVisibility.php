<?php

namespace App\Filament\Support;

use App\Models\Assignment;
use App\Models\AssignmentStatus;

class AssignmentActionVisibility
{
    public static function isVirtualRecord(Assignment $record): bool
    {
        return $record->id === null;
    }

    public static function hasEmployee(Assignment $record): bool
    {
        return filled($record->employee_id);
    }

    public static function hasHolder(Assignment $record): bool
    {
        return filled($record->employee_id)
            || filled($record->assigned_department)
            || filled($record->assigned_location);
    }

    public static function hasAssetCode(Assignment $record): bool
    {
        return filled($record->asset?->Asset_Code);
    }

    public static function isInactiveAssignment(Assignment $record): bool
    {
        $inactiveStatusId = AssignmentStatus::findByEnglishName('Inactive')?->id;

        return $inactiveStatusId !== null
            && (int) $record->assignment_status === (int) $inactiveStatusId;
    }

    /**
     * Asset is held by an employee or assigned to a department/location (not unassigned stock).
     */
    public static function isActivelyAssigned(Assignment $record): bool
    {
        return ! static::isVirtualRecord($record)
            && static::hasHolder($record)
            && ! static::isInactiveAssignment($record);
    }

    public static function canOutbound(Assignment $record): bool
    {
        return static::isVirtualRecord($record)
            || ! static::hasHolder($record)
            || static::isInactiveAssignment($record);
    }

    public static function canInbound(Assignment $record): bool
    {
        return static::isActivelyAssigned($record);
    }

    public static function canTransfer(Assignment $record): bool
    {
        return static::isActivelyAssigned($record) && static::hasAssetCode($record);
    }

    public static function canCreateHandover(Assignment $record): bool
    {
        return static::isActivelyAssigned($record) && static::hasAssetCode($record);
    }
}
