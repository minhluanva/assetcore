@php
    $departmentCounts = \Illuminate\Support\Facades\Cache::remember(
        'sidebar_department_counts_v3',
        300,
        function () {
            $activeStatusId = \App\Models\AssignmentStatus::findByEnglishName('Active')?->id;
            $activeCond = $activeStatusId
                ? "(assignment_status = {$activeStatusId} OR end_date IS NULL)"
                : "end_date IS NULL";

            return \Illuminate\Support\Facades\DB::table('assignments')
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
        }
    );

    $totalAssignments = \Illuminate\Support\Facades\Cache::remember(
        'sidebar_total_assignments_count',
        300,
        fn() => \App\Models\Asset::where('asset_type', 'hardware')->whereHas('hardware')->count()
    );

    $initialDept = request()->input('tableFilters.department.value') ?? '';
    $isAssignmentsRoute = request()->routeIs('filament.admin.resources.assignments.*');
    $isActive = $isAssignmentsRoute && !$initialDept;
@endphp

<ul class="fi-sidebar-nav-groups -mx-2 my-1">
    <li class="fi-sidebar-item {{ $isActive ? 'fi-active fi-sidebar-item-active' : '' }}" x-data="{
        open: $persist({{ !empty($initialDept) ? 'true' : 'false' }}).as('sidebar_assignments_dept_open'),
        currentDept: new URLSearchParams(window.location.search).get('tableFilters[department][value]') || '{{ addslashes($initialDept) }}',
        isAssignmentsRoute: {{ $isAssignmentsRoute ? 'true' : 'false' }},
        init() {
            const updateDept = () => {
                const params = new URLSearchParams(window.location.search);
                const dept = params.get('tableFilters[department][value]') || '';
                this.currentDept = dept;
                if (dept) {
                    this.open = true;
                }
            };
            window.addEventListener('popstate', updateDept);
            document.addEventListener('livewire:navigated', updateDept);
            const originalPushState = history.pushState;
            const originalReplaceState = history.replaceState;
            history.pushState = function() { originalPushState.apply(this, arguments); updateDept(); };
            history.replaceState = function() { originalReplaceState.apply(this, arguments); updateDept(); };
            if (window.Livewire) { Livewire.hook('commit', () => { setTimeout(updateDept, 50); }); }
        }
    }">
        <div class="relative flex items-center rounded-lg transition duration-75">
            <a href="{{ route('filament.admin.resources.assignments.index') }}"
               x-bind:style="$store.sidebar.isOpen ? 'padding-right: 3.25rem !important; padding-left: 0.75rem !important;' : 'padding: 0.5rem 0 !important; justify-content: center !important;'"
               class="fi-sidebar-item-button flex flex-1 items-center rounded-lg py-2 text-sm font-medium outline-none transition duration-75 text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-white/5 {{ $isActive ? 'fi-active fi-sidebar-item-active font-semibold' : '' }}"
               x-bind:class="{
                   'justify-between': $store.sidebar.isOpen,
                   'justify-center px-0': !$store.sidebar.isOpen
               }"
               title="{{ __('Assignments') }}">
                <div class="flex items-center gap-x-3 truncate" x-bind:class="{ 'justify-center w-full': !$store.sidebar.isOpen }">
                    <x-heroicon-o-document-duplicate class="fi-sidebar-item-icon h-6 w-6 shrink-0 text-gray-400 dark:text-gray-500 transition duration-75" />
                    <span x-show="$store.sidebar.isOpen" class="fi-sidebar-item-label truncate">
                        {{ __('Assignments') }}
                    </span>
                </div>

                @if($totalAssignments > 0)
                <span x-show="$store.sidebar.isOpen"
                      class="inline-flex items-center shrink-0 rounded-full px-2 py-0.5 text-xs font-bold transition duration-75 {{ $isActive ? 'bg-white/25 text-white' : 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' }}">
                    {{ number_format($totalAssignments) }}
                </span>
                @endif
            </a>

            <!-- Interactive Toggle Button -->
            <button type="button" x-show="$store.sidebar.isOpen" @click.stop="open = !open"
                    class="absolute right-1 flex h-7 w-7 items-center justify-center rounded-md p-1 transition duration-150 {{ $isActive ? 'text-white/80 hover:bg-white/20 hover:text-white' : 'text-gray-400 hover:bg-gray-200/70 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white' }}"
                    title="{{ __('Toggle Departments') }}">
                <svg class="h-3.5 w-3.5 transition-transform duration-200" x-bind:class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                </svg>
            </button>
        </div>

        <!-- Department Sub-folders List with Accent Border -->
        <ul x-show="$store.sidebar.isOpen && open" x-collapse style="display: none;"
            class="fi-sidebar-sub-group-items border-s-2 border-cyan-500/30 dark:border-cyan-400/20 ms-6 mt-1.5 space-y-1 ps-2.5">
            @foreach($departmentCounts as $dept => $count)
                @php
                    $isDeptActive = $isAssignmentsRoute && $initialDept === $dept;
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
</ul>