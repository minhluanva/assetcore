@php
    $sidebarData = \Illuminate\Support\Facades\Cache::remember(
        'sidebar_category_counts_v3',
        300,
        function (): array {
            $computerIds = \App\Models\HardwareType::getTypeIdsByCategory(\App\Models\HardwareType::CATEGORY_COMPUTER) ?: [-1];
            $monitorIds = \App\Models\HardwareType::getTypeIdsByCategory(\App\Models\HardwareType::CATEGORY_MONITOR) ?: [-1];
            $toolIds = \App\Models\HardwareType::getTypeIdsByCategory(\App\Models\HardwareType::CATEGORY_TOOL) ?: [-1];

            $counts = \Illuminate\Support\Facades\DB::table('assets')
                ->join('hardware', 'assets.id', '=', 'hardware.asset_id')
                ->where('assets.asset_type', 'hardware')
                ->selectRaw('hardware.hardware_type, COUNT(*) as total')
                ->groupBy('hardware.hardware_type')
                ->pluck('total', 'hardware_type')
                ->toArray();

            $sumIds = function (array $ids) use ($counts): int {
                $sum = 0;
                foreach ($ids as $id) {
                    $sum += (int) ($counts[$id] ?? 0);
                }
                return $sum;
            };

            $factories = \App\Models\DeviceLocation::getSelectOptions();

            $buildFactoryBreakdown = function (array $typeIds) use ($factories): array {
                $totalCategory = \Illuminate\Support\Facades\DB::table('assets')
                    ->join('hardware', 'assets.id', '=', 'hardware.asset_id')
                    ->where('assets.asset_type', 'hardware')
                    ->whereIn('hardware.hardware_type', $typeIds)
                    ->count();

                $rows = \Illuminate\Support\Facades\DB::table('assets')
                    ->join('hardware', 'assets.id', '=', 'hardware.asset_id')
                    ->where('assets.asset_type', 'hardware')
                    ->whereIn('hardware.hardware_type', $typeIds)
                    ->whereNotNull('assets.factory_id')
                    ->selectRaw('assets.factory_id, COUNT(*) as total')
                    ->groupBy('assets.factory_id')
                    ->pluck('total', 'factory_id')
                    ->toArray();

                $assignedSum = 0;
                $items = [];
                foreach ($factories as $fid => $fname) {
                    $cnt = (int) ($rows[$fid] ?? 0);
                    $assignedSum += $cnt;
                    $items[] = [
                        'id' => (string) $fid,
                        'name' => $fname,
                        'count' => $cnt,
                    ];
                }

                $unassigned = max(0, $totalCategory - $assignedSum);
                if ($unassigned > 0) {
                    $items[] = [
                        'id' => '__unassigned__',
                        'name' => __('Unassigned Factory'),
                        'count' => $unassigned,
                        'is_unassigned' => true,
                    ];
                }

                return $items;
            };

            return [
                'computers' => $sumIds($computerIds),
                'monitors' => $sumIds($monitorIds),
                'tools' => $sumIds($toolIds),
                'factory_computers' => $buildFactoryBreakdown($computerIds),
                'factory_monitors' => $buildFactoryBreakdown($monitorIds),
                'factory_tools' => $buildFactoryBreakdown($toolIds),
            ];
        }
    );

    $departmentCounts = \Illuminate\Support\Facades\Cache::remember(
        'sidebar_department_counts_v3',
        300,
        function () {
            $computerIds = \App\Models\HardwareType::getTypeIdsByCategory(\App\Models\HardwareType::CATEGORY_COMPUTER) ?: [-1];
            $activeStatusId = \App\Models\AssignmentStatus::findByEnglishName('Active')?->id;
            $activeCond = $activeStatusId
                ? "(assignment_status = {$activeStatusId} OR end_date IS NULL)"
                : "end_date IS NULL";

            return \Illuminate\Support\Facades\DB::table('assignments')
                ->join('assets', 'assignments.asset_id', '=', 'assets.id')
                ->join('hardware', 'assets.id', '=', 'hardware.asset_id')
                ->leftJoin('users', 'assignments.employee_id', '=', 'users.manv')
                ->where('assets.asset_type', 'hardware')
                ->whereIn('hardware.hardware_type', $computerIds)
                ->whereIn('assignments.id', function ($subQuery) use ($activeCond) {
                    $subQuery->selectRaw("
                        COALESCE(
                            MAX(CASE WHEN {$activeCond} AND (
                                (employee_id IS NOT NULL AND employee_id != '')
                                OR (assigned_department IS NOT NULL AND assigned_department != '')
                            ) THEN id END),
                            MAX(id)
                        )
                    ")
                    ->from('assignments')
                    ->groupBy('asset_id');
                })
                ->selectRaw("COALESCE(NULLIF(assignments.assigned_department, ''), NULLIF(users.department, ''), NULLIF(assets.department, '')) as dept, COUNT(DISTINCT assets.id) as total")
                ->havingRaw("dept IS NOT NULL AND dept != ''")
                ->groupBy('dept')
                ->orderBy('dept')
                ->pluck('total', 'dept')
                ->toArray();
        }
    );

    $initialDept = request()->input('tableFilters.department.value') ?? '';
    $initialFactory = (string) (request()->input('tableFilters.factory_id.value') ?? '');

    $isComputersRoute = request()->routeIs('filament.admin.resources.assignments.*');
    $isMonitorsRoute = request()->routeIs('filament.admin.resources.monitors.*');
    $isToolsRoute = request()->routeIs('filament.admin.resources.tools.*');

    $isComputersActive = $isComputersRoute && !$initialDept && !$initialFactory;
    $isMonitorsActive = $isMonitorsRoute && !$initialFactory;
    $isToolsActive = $isToolsRoute && !$initialFactory;
@endphp

<ul class="fi-sidebar-nav-groups -mx-2 my-1 space-y-1">
    {{-- 1. Computers (Laptop & Desktop) --}}
    <li class="fi-sidebar-item {{ $isComputersActive ? 'fi-active fi-sidebar-item-active' : '' }}" x-data="{
        open: {{ ($isComputersRoute) ? 'true' : 'false' }},
    }">
        <div class="relative flex items-center rounded-lg transition duration-75">
            <a href="{{ route('filament.admin.resources.assignments.index') }}"
               x-bind:style="$store.sidebar.isOpen ? 'padding-right: 3.25rem !important; padding-left: 0.75rem !important;' : 'padding: 0.5rem 0 !important; justify-content: center !important;'"
               class="fi-sidebar-item-button flex flex-1 items-center rounded-lg py-2 text-sm font-medium outline-none transition duration-75 text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-white/5 {{ $isComputersActive ? 'fi-active fi-sidebar-item-active font-semibold' : '' }}"
               x-bind:class="{
                   'justify-between': $store.sidebar.isOpen,
                   'justify-center px-0': !$store.sidebar.isOpen
               }"
               title="{{ __('Computers (Laptop & Desktop)') }}">
                <div class="flex items-center gap-x-3 truncate" x-bind:class="{ 'justify-center w-full': !$store.sidebar.isOpen }">
                    <x-heroicon-o-computer-desktop class="fi-sidebar-item-icon h-6 w-6 shrink-0 text-gray-400 dark:text-gray-500 transition duration-75" />
                    <span x-show="$store.sidebar.isOpen" class="fi-sidebar-item-label truncate">
                        {{ __('Computers') }}
                    </span>
                </div>

                @if(($sidebarData['computers'] ?? 0) > 0)
                <span x-show="$store.sidebar.isOpen"
                      class="inline-flex items-center shrink-0 rounded-full px-2 py-0.5 text-xs font-bold transition duration-75 {{ $isComputersActive ? 'bg-white/25 text-white' : 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' }}">
                    {{ number_format($sidebarData['computers']) }}
                </span>
                @endif
            </a>

            <button type="button" x-show="$store.sidebar.isOpen" @click.stop="open = !open"
                    class="absolute right-1 flex h-7 w-7 items-center justify-center rounded-md p-1 transition duration-150 {{ $isComputersActive ? 'text-white/80 hover:bg-white/20 hover:text-white' : 'text-gray-400 hover:bg-gray-200/70 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white' }}"
                    title="{{ __('Toggle Filters') }}">
                <svg class="h-3.5 w-3.5 transition-transform duration-200" x-bind:class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                </svg>
            </button>
        </div>

        <ul x-show="$store.sidebar.isOpen && open" x-collapse style="display: none;"
            class="fi-sidebar-sub-group-items border-s-2 border-cyan-500/30 dark:border-cyan-400/20 ms-6 mt-1.5 space-y-1 ps-2.5">
            @if(!empty($sidebarData['factory_computers']))
                <li class="px-2.5 pt-0.5 pb-0.5 text-[10px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                    {{ __('Factory') }}
                </li>
            @endif
            @foreach($sidebarData['factory_computers'] ?? [] as $f)
                @php
                    $isFacActive = $isComputersRoute && $initialFactory === (string) $f['id'];
                    $isUnassigned = !empty($f['is_unassigned']);
                @endphp
                <li>
                    <a href="{{ route('filament.admin.resources.assignments.index', ['tableFilters' => ['factory_id' => ['value' => $f['id']]]]) }}"
                       class="group flex items-center justify-between gap-x-2 rounded-md px-2.5 py-1.5 text-xs font-semibold transition duration-150 {{ $isFacActive ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300' : ($isUnassigned ? 'text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5') }}">
                        <div class="flex items-center gap-x-2 truncate">
                            <x-heroicon-m-building-office-2 class="h-3.5 w-3.5 shrink-0 {{ $isFacActive ? 'text-amber-600' : ($isUnassigned ? 'text-gray-400' : 'text-gray-400 group-hover:text-amber-500') }}" />
                            <span class="truncate">{{ $f['name'] }}</span>
                        </div>
                        <span class="ml-auto rounded-full px-1.5 py-0.2 text-[10px] font-semibold bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300">
                            {{ $f['count'] }}
                        </span>
                    </a>
                </li>
            @endforeach

            @if(!empty($departmentCounts))
                <li class="px-2.5 pt-2 pb-0.5 mt-1 border-t border-gray-200/70 dark:border-white/10 text-[10px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                    {{ __('Department') }}
                </li>
            @endif

            @foreach($departmentCounts as $dept => $count)
                @php
                    $isDeptActive = $isComputersRoute && $initialDept === $dept;
                @endphp
                <li>
                    <a href="{{ route('filament.admin.resources.assignments.index', ['tableFilters' => ['department' => ['value' => $dept]]]) }}"
                       class="group flex items-center justify-between gap-x-2 rounded-md px-2.5 py-1.5 text-xs font-medium transition duration-150 {{ $isDeptActive ? 'bg-cyan-50 text-cyan-700 font-bold dark:bg-cyan-950/50 dark:text-cyan-300' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                        <div class="flex items-center gap-x-2 truncate">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full transition-all duration-150 {{ $isDeptActive ? 'bg-cyan-500 scale-125 ring-2 ring-cyan-300 dark:ring-cyan-800' : 'bg-gray-400 group-hover:bg-cyan-400 dark:bg-gray-500' }}"></span>
                            <span class="truncate">{{ $dept }}</span>
                        </div>
                        <span class="ml-auto rounded-full px-1.5 py-0.2 text-[10px] font-semibold {{ $isDeptActive ? 'bg-cyan-200/80 text-cyan-800 dark:bg-cyan-900/80 dark:text-cyan-200' : 'bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400' }}">
                            {{ $count }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </li>

    {{-- 2. Monitors --}}
    <li class="fi-sidebar-item {{ $isMonitorsActive ? 'fi-active fi-sidebar-item-active' : '' }}" x-data="{
        open: {{ ($isMonitorsRoute) ? 'true' : 'false' }},
    }">
        <div class="relative flex items-center rounded-lg transition duration-75">
            <a href="{{ route('filament.admin.resources.monitors.index') }}"
               x-bind:style="$store.sidebar.isOpen ? 'padding-right: 3.25rem !important; padding-left: 0.75rem !important;' : 'padding: 0.5rem 0 !important; justify-content: center !important;'"
               class="fi-sidebar-item-button flex flex-1 items-center rounded-lg py-2 text-sm font-medium outline-none transition duration-75 text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-white/5 {{ $isMonitorsActive ? 'fi-active fi-sidebar-item-active font-semibold' : '' }}"
               x-bind:class="{
                   'justify-between': $store.sidebar.isOpen,
                   'justify-center px-0': !$store.sidebar.isOpen
               }"
               title="{{ __('Monitors') }}">
                <div class="flex items-center gap-x-3 truncate" x-bind:class="{ 'justify-center w-full': !$store.sidebar.isOpen }">
                    <x-heroicon-o-tv class="fi-sidebar-item-icon h-6 w-6 shrink-0 text-gray-400 dark:text-gray-500 transition duration-75" />
                    <span x-show="$store.sidebar.isOpen" class="fi-sidebar-item-label truncate">
                        {{ __('Monitors') }}
                    </span>
                </div>

                @if(($sidebarData['monitors'] ?? 0) > 0)
                <span x-show="$store.sidebar.isOpen"
                      class="inline-flex items-center shrink-0 rounded-full px-2 py-0.5 text-xs font-bold transition duration-75 {{ $isMonitorsActive ? 'bg-white/25 text-white' : 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' }}">
                    {{ number_format($sidebarData['monitors']) }}
                </span>
                @endif
            </a>

            <button type="button" x-show="$store.sidebar.isOpen" @click.stop="open = !open"
                    class="absolute right-1 flex h-7 w-7 items-center justify-center rounded-md p-1 transition duration-150 {{ $isMonitorsActive ? 'text-white/80 hover:bg-white/20 hover:text-white' : 'text-gray-400 hover:bg-gray-200/70 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white' }}"
                    title="{{ __('Toggle Factories') }}">
                <svg class="h-3.5 w-3.5 transition-transform duration-200" x-bind:class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                </svg>
            </button>
        </div>

        <ul x-show="$store.sidebar.isOpen && open" x-collapse style="display: none;"
            class="fi-sidebar-sub-group-items border-s-2 border-indigo-500/30 dark:border-indigo-400/20 ms-6 mt-1.5 space-y-1 ps-2.5">
            @foreach($sidebarData['factory_monitors'] ?? [] as $f)
                @php
                    $isFacActive = $isMonitorsRoute && $initialFactory === (string) $f['id'];
                    $isUnassigned = !empty($f['is_unassigned']);
                @endphp
                <li>
                    <a href="{{ route('filament.admin.resources.monitors.index', ['tableFilters' => ['factory_id' => ['value' => $f['id']]]]) }}"
                       class="group flex items-center justify-between gap-x-2 rounded-md px-2.5 py-1.5 text-xs font-medium transition duration-150 {{ $isFacActive ? 'bg-indigo-50 text-indigo-700 font-bold dark:bg-indigo-950/50 dark:text-indigo-300' : ($isUnassigned ? 'text-amber-600 hover:bg-amber-50/70 dark:text-amber-400 dark:hover:bg-white/5' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5') }}">
                        <div class="flex items-center gap-x-2 truncate">
                            <x-heroicon-m-building-office-2 class="h-3.5 w-3.5 shrink-0 {{ $isFacActive ? 'text-indigo-600' : ($isUnassigned ? 'text-amber-500' : 'text-gray-400') }}" />
                            <span class="truncate">{{ $f['name'] }}</span>
                        </div>
                        <span class="ml-auto rounded-full px-1.5 py-0.2 text-[10px] font-semibold bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300">
                            {{ $f['count'] }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </li>

    {{-- 3. Tools & Equipment (Công cụ dụng cụ / CCDC) --}}
    <li class="fi-sidebar-item {{ $isToolsActive ? 'fi-active fi-sidebar-item-active' : '' }}" x-data="{
        open: {{ ($isToolsRoute) ? 'true' : 'false' }},
    }">
        <div class="relative flex items-center rounded-lg transition duration-75">
            <a href="{{ route('filament.admin.resources.tools.index') }}"
               x-bind:style="$store.sidebar.isOpen ? 'padding-right: 3.25rem !important; padding-left: 0.75rem !important;' : 'padding: 0.5rem 0 !important; justify-content: center !important;'"
               class="fi-sidebar-item-button flex flex-1 items-center rounded-lg py-2 text-sm font-medium outline-none transition duration-75 text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-white/5 {{ $isToolsActive ? 'fi-active fi-sidebar-item-active font-semibold' : '' }}"
               x-bind:class="{
                   'justify-between': $store.sidebar.isOpen,
                   'justify-center px-0': !$store.sidebar.isOpen
               }"
               title="{{ __('Tools & Equipment') }}">
                <div class="flex items-center gap-x-3 truncate" x-bind:class="{ 'justify-center w-full': !$store.sidebar.isOpen }">
                    <x-heroicon-o-wrench-screwdriver class="fi-sidebar-item-icon h-6 w-6 shrink-0 text-gray-400 dark:text-gray-500 transition duration-75" />
                    <span x-show="$store.sidebar.isOpen" class="fi-sidebar-item-label truncate">
                        {{ __('Tools & Equipment') }}
                    </span>
                </div>

                @if(($sidebarData['tools'] ?? 0) > 0)
                <span x-show="$store.sidebar.isOpen"
                      class="inline-flex items-center shrink-0 rounded-full px-2 py-0.5 text-xs font-bold transition duration-75 {{ $isToolsActive ? 'bg-white/25 text-white' : 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' }}">
                    {{ number_format($sidebarData['tools']) }}
                </span>
                @endif
            </a>

            <button type="button" x-show="$store.sidebar.isOpen" @click.stop="open = !open"
                    class="absolute right-1 flex h-7 w-7 items-center justify-center rounded-md p-1 transition duration-150 {{ $isToolsActive ? 'text-white/80 hover:bg-white/20 hover:text-white' : 'text-gray-400 hover:bg-gray-200/70 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white' }}"
                    title="{{ __('Toggle Factories') }}">
                <svg class="h-3.5 w-3.5 transition-transform duration-200" x-bind:class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                </svg>
            </button>
        </div>

        <ul x-show="$store.sidebar.isOpen && open" x-collapse style="display: none;"
            class="fi-sidebar-sub-group-items border-s-2 border-emerald-500/30 dark:border-emerald-400/20 ms-6 mt-1.5 space-y-1 ps-2.5">
            @foreach($sidebarData['factory_tools'] ?? [] as $f)
                @php
                    $isFacActive = $isToolsRoute && $initialFactory === (string) $f['id'];
                    $isUnassigned = !empty($f['is_unassigned']);
                @endphp
                <li>
                    <a href="{{ route('filament.admin.resources.tools.index', ['tableFilters' => ['factory_id' => ['value' => $f['id']]]]) }}"
                       class="group flex items-center justify-between gap-x-2 rounded-md px-2.5 py-1.5 text-xs font-medium transition duration-150 {{ $isFacActive ? 'bg-emerald-50 text-emerald-700 font-bold dark:bg-emerald-950/50 dark:text-emerald-300' : ($isUnassigned ? 'text-amber-600 hover:bg-amber-50/70 dark:text-amber-400 dark:hover:bg-white/5' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5') }}">
                        <div class="flex items-center gap-x-2 truncate">
                            <x-heroicon-m-building-office-2 class="h-3.5 w-3.5 shrink-0 {{ $isFacActive ? 'text-emerald-600' : ($isUnassigned ? 'text-amber-500' : 'text-gray-400') }}" />
                            <span class="truncate">{{ $f['name'] }}</span>
                        </div>
                        <span class="ml-auto rounded-full px-1.5 py-0.2 text-[10px] font-semibold bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300">
                            {{ $f['count'] }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </li>
</ul>
