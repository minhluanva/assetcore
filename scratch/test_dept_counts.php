<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$activeStatusId = \App\Models\AssignmentStatus::findByEnglishName('Active')?->id;
$activeCond = $activeStatusId
    ? "(assignment_status = {$activeStatusId} OR end_date IS NULL)"
    : "end_date IS NULL";

$counts = \DB::table('assignments')
    ->join('assets', 'assignments.asset_id', '=', 'assets.id')
    ->join('users', 'assignments.employee_id', '=', 'users.id_num')
    ->where('assets.asset_type', 'hardware')
    ->whereNotNull('users.department')
    ->where('users.department', '!=', '')
    ->whereIn('assignments.id', function ($subQuery) use ($activeCond) {
        $subQuery->selectRaw("
            COALESCE(
                MAX(CASE WHEN {$activeCond} AND employee_id IS NOT NULL AND employee_id != '' THEN id END),
                MAX(id)
            )
        ")
        ->from('assignments')
        ->groupBy('asset_id');
    })
    ->selectRaw('users.department, COUNT(DISTINCT assets.id) as total')
    ->groupBy('users.department')
    ->orderBy('users.department')
    ->pluck('total', 'department')
    ->toArray();

echo "Department Counts (Active/Current Hardware Assets per Dept):\n";
print_r($counts);
echo "\nSum of assigned hardware assets across all departments: " . array_sum($counts) . "\n";

$totalHardwareAssets = \App\Models\Asset::where('asset_type', 'hardware')->whereHas('hardware')->count();
echo "Total Hardware Assets in System: " . $totalHardwareAssets . "\n";

$inStockCount = (int) \Illuminate\Support\Facades\DB::selectOne("
    SELECT COUNT(*) as cnt
    FROM assets a
    JOIN hardware hw ON hw.asset_id = a.id
    LEFT JOIN assignments asg
        ON asg.asset_id = a.id AND asg.end_date IS NULL
    WHERE asg.id IS NULL OR asg.employee_id IS NULL OR asg.employee_id = ''
")->cnt;
echo "Unassigned / In Stock Hardware Assets: " . $inStockCount . "\n";
