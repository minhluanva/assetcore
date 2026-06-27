<?php

namespace App\Filament\App\Widgets;

use App\Models\Assignment;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class UserTotalAssets extends BaseWidget
{
    use HasWidgetShield;

    protected static ?int $sort = -4;
    protected static ?string $pollingInterval = null;

    protected int | string | array $columnSpan = 'one-third';

    protected function getColumns(): int
    {
        return 2;
    }

    public function getStats(): array
    {
        $assignmentCounts = Assignment::where('employee_id', auth()->user()->manv)
            ->join('assignment_statuses', 'assignments.assignment_status', '=', 'assignment_statuses.id')
            ->select('assignment_statuses.assignment_status', DB::raw('count(*) as count'))
            ->groupBy('assignment_statuses.assignment_status')
            ->pluck('count', 'assignment_statuses.assignment_status')
            ->toArray();

        // Extract the counts we need
        $activeCount = $assignmentCounts['Active'] ?? 0;
        $pendingCount = $assignmentCounts['Pending Approval'] ?? 0;
        $relevantTotal = $activeCount + $pendingCount;
        $totalAssignments = array_sum($assignmentCounts);

        $activeToTotal = "$activeCount / $relevantTotal";

        return [
            Stat::make(__('Approved Active Assignments'), $activeToTotal)
                ->icon('heroicon-o-check-circle')
                ->description(__('Currently held assets'))
                ->color('success'),
            Stat::make(__('Total Accumulated Assets'), $totalAssignments)
                ->icon('heroicon-o-key')
                ->description(__('All time history'))
                ->color('info'),
        ];
    }
}
